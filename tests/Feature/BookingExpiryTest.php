<?php

namespace Tests\Feature;

use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Support\SchedulerHeartbeat;
use App\Notifications\BookingStatusChanged;
use Database\Seeders\SettingSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Tests\TestCase;

class BookingExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        $this->withoutDefer();
        Notification::fake();
        $this->travelTo(today()->setTime(10, 0)); // daytime, whatever time CI runs at
    }

    private function booking(BookingStatus $status, int $pickupDay, int $returnDay): Booking
    {
        return Booking::factory()->create([
            'status' => $status,
            'pickup_date' => today()->addDays($pickupDay),
            'return_date' => today()->addDays($returnDay),
        ]);
    }

    public function test_pending_request_past_its_pickup_date_is_cancelled_and_frees_the_car(): void
    {
        $stale = $this->booking(BookingStatus::Pending, -1, 2);

        $this->assertFalse($stale->vehicle->isAvailableBetween(today(), today()->addDay()));

        $this->artisan('bookings:expire')->assertSuccessful();

        $stale->refresh();
        $this->assertSame(BookingStatus::Cancelled, $stale->status);
        $this->assertNotNull($stale->cancelled_at);
        $this->assertStringContainsString('not confirmed before the pickup date', $stale->admin_notes);
        $this->assertTrue($stale->vehicle->isAvailableBetween(today(), today()->addDay()));
        Notification::assertSentOnDemand(BookingStatusChanged::class);
    }

    public function test_pending_request_picking_up_today_or_later_is_kept(): void
    {
        $today = $this->booking(BookingStatus::Pending, 0, 2);
        $future = $this->booking(BookingStatus::Pending, 5, 7);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Pending, $today->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $future->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_confirmed_no_show_is_cancelled_after_the_grace_day(): void
    {
        config(['bookings.no_show_after_days' => 1]);
        $graceDay = $this->booking(BookingStatus::Confirmed, -1, 3);   // pickup yesterday: staff still have today
        $noShow = $this->booking(BookingStatus::Confirmed, -2, 3);     // pickup two days ago

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Confirmed, $graceDay->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $noShow->fresh()->status);
        $this->assertStringContainsString('No-show', $noShow->fresh()->admin_notes);
    }

    public function test_no_show_expiry_can_be_switched_off(): void
    {
        config(['bookings.no_show_after_days' => null]);
        $confirmed = $this->booking(BookingStatus::Confirmed, -10, -5);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_cars_on_rent_and_finished_bookings_are_never_touched(): void
    {
        $overdue = $this->booking(BookingStatus::Active, -10, -2);
        $overdue->vehicle->update(['status' => VehicleStatus::Rented]);
        $completed = $this->booking(BookingStatus::Completed, -10, -5);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Active, $overdue->fresh()->status);
        $this->assertSame(VehicleStatus::Rented, $overdue->vehicle->fresh()->status);
        $this->assertSame(BookingStatus::Completed, $completed->fresh()->status);
    }

    public function test_dry_run_changes_nothing(): void
    {
        $stale = $this->booking(BookingStatus::Pending, -3, -1);

        $this->artisan('bookings:expire', ['--dry-run' => true])
            ->expectsOutputToContain($stale->reference)
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Pending, $stale->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_a_booking_confirmed_meanwhile_is_not_cancelled(): void
    {
        // The expiry job loaded this booking as Pending; staff confirm it before the job gets to it.
        $loaded = $this->booking(BookingStatus::Pending, -1, 2);
        Booking::whereKey($loaded->id)->update(['status' => BookingStatus::Active]);

        try {
            app(TransitionBooking::class)($loaded, BookingStatus::Cancelled);
            $this->fail('A stale copy must not be able to cancel a booking that moved on.');
        } catch (InvalidArgumentException) {
        }

        $this->assertSame(BookingStatus::Active, $loaded->fresh()->status);
    }

    public function test_quiet_hours_cancel_nothing_but_prove_cron_is_alive(): void
    {
        $stale = $this->booking(BookingStatus::Pending, -1, 2);
        $this->travelTo(today()->setTime(23, 30));

        $this->artisan('bookings:expire')->expectsOutputToContain('Quiet hours')->assertSuccessful();

        $this->assertSame(BookingStatus::Pending, $stale->fresh()->status);
        Notification::assertNothingSent();
        $this->assertTrue(SchedulerHeartbeat::isHealthy());
    }

    public function test_any_time_option_runs_during_quiet_hours(): void
    {
        $stale = $this->booking(BookingStatus::Pending, -1, 2);
        $this->travelTo(today()->setTime(2, 0));

        $this->artisan('bookings:expire', ['--any-time' => true])->assertSuccessful();

        $this->assertSame(BookingStatus::Cancelled, $stale->fresh()->status);
    }

    public function test_it_is_scheduled_hourly(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'bookings:expire'));

        $this->assertNotNull($event, 'bookings:expire is not scheduled');
        $this->assertSame('0 * * * *', $event->expression);
    }
}
