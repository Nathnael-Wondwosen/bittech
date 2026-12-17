<?php

namespace App\Console\Commands;

use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Models\Activity;
use App\Models\Booking;
use App\Support\SchedulerHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Releases cars held by bookings that will never happen, so they can be booked again:
 *  - Pending requests whose pickup date has passed without the office confirming them.
 *  - Confirmed bookings never handed over, config('bookings.no_show_after_days') days after pickup.
 *
 * Each one is cancelled through the normal workflow: the reason goes into the internal notes,
 * the change is in the activity log, and the customer gets the usual cancellation e-mail / SMS.
 * Bookings that are on rent are never touched.
 *
 * Safe to run as often as you like (it only acts on what is due), and it keeps its own quiet
 * hours in APP_TIMEZONE, so a plain hourly cPanel cron job works whatever the server's clock
 * says. Also registered with the Laravel scheduler (routes/console.php) for servers that use it.
 */
class ExpireStaleBookings extends Command
{
    protected $signature = 'bookings:expire
        {--dry-run : List what would be cancelled, change nothing}
        {--any-time : Run even during quiet hours (customers may get a text at night)}';

    /** Cancellations (and their customer SMS) only go out from 07:00 until 21:59, local time. */
    public const FIRST_HOUR = 7;

    public const LAST_HOUR = 21;

    protected $description = 'Cancel unconfirmed requests whose pickup date has passed, and confirmed no-shows';

    public function handle(TransitionBooking $transition): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $this->option('any-time') && ! self::isDaytime()) {
            SchedulerHeartbeat::record(); // the cron job is alive, it is just night time
            $this->info(sprintf('Quiet hours (%02d:00 to %02d:59 only, %s): nothing done. Use --any-time to run now.',
                self::FIRST_HOUR, self::LAST_HOUR, config('app.timezone')));

            return self::SUCCESS;
        }

        Activity::$logConsole = true; // staff should see these cancellations in the activity log
        $cancelled = 0;
        $failed = 0;

        foreach ($this->rules() as [$query, $reason]) {
            $query->with('vehicle')->chunkById(100, function ($bookings) use ($transition, $reason, $dryRun, &$cancelled, &$failed) {
                foreach ($bookings as $booking) {
                    /** @var Booking $booking */
                    $line = "{$booking->reference} ({$booking->status->getLabel()}, pickup {$booking->pickup_date->toDateString()}, {$booking->vehicle?->name})";

                    if ($dryRun) {
                        $this->line("Would cancel {$line}: {$reason}");
                        $cancelled++;

                        continue;
                    }

                    try {
                        $transition($booking, BookingStatus::Cancelled, $reason);
                        $this->line("Cancelled {$line}");
                        $cancelled++;
                    } catch (InvalidArgumentException) {
                        // Staff moved it in the meantime (confirmed, handed over...): leave it alone.
                    } catch (Throwable $e) {
                        report($e);
                        $this->error("Could not cancel {$line}: {$e->getMessage()}");
                        $failed++;
                    }
                }
            });
        }

        if ($dryRun) {
            $this->info("{$cancelled} booking(s) would be cancelled.");

            return self::SUCCESS;
        }

        SchedulerHeartbeat::record();

        if ($cancelled > 0 || $failed > 0) {
            Log::info('bookings:expire', ['cancelled' => $cancelled, 'failed' => $failed]);
        }
        $this->info("{$cancelled} stale booking(s) cancelled.".($failed ? " {$failed} failed, see the log." : ''));

        // Always succeed: one bad row must not stop the customer messages already queued for the others.
        return self::SUCCESS;
    }

    public static function isDaytime(): bool
    {
        $hour = now()->hour; // APP_TIMEZONE, not the server's clock

        return $hour >= self::FIRST_HOUR && $hour <= self::LAST_HOUR;
    }

    /** @return list<array{0: Builder, 1: string}> */
    private function rules(): array
    {
        $today = today();

        $rules = [[
            Booking::query()->where('status', BookingStatus::Pending)->whereDate('pickup_date', '<', $today),
            'Expired automatically: the request was not confirmed before the pickup date.',
        ]];

        $grace = config('bookings.no_show_after_days');

        if (is_numeric($grace) && (int) $grace >= 0) {
            $days = (int) $grace;
            $rules[] = [
                Booking::query()->where('status', BookingStatus::Confirmed)->whereDate('pickup_date', '<', $today->copy()->subDays($days)),
                "No-show: cancelled automatically, the car was not handed over within {$days} day(s) after the pickup date.",
            ];
        }

        return $rules;
    }
}
