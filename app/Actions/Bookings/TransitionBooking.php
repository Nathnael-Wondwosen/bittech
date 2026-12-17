<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Notifications\BookingStatusChanged;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Moves a booking through its workflow and keeps the vehicle status in sync:
 *   Pending → Confirmed → Active (On Rent) → Completed
 *   Pending/Confirmed → Cancelled
 */
class TransitionBooking
{
    public function __invoke(Booking $booking, BookingStatus $to, ?string $note = null): Booking
    {
        $booking = DB::transaction(function () use ($booking, $to, $note) {
            // Re-read under a row lock: another staff member, or the expiry job, may have moved
            // this booking since it was loaded. Decide on the current status, not a stale copy.
            Booking::query()->whereKey($booking->getKey())->lockForUpdate()->value('id');
            $booking->refresh();

            if (! $booking->status->canTransitionTo($to)) {
                throw new InvalidArgumentException("A {$booking->status->getLabel()} booking cannot be moved to {$to->getLabel()}.");
            }

            $booking->status = $to;

            match ($to) {
                BookingStatus::Confirmed => $booking->confirmed_at = now(),
                BookingStatus::Cancelled => $booking->cancelled_at = now(),
                BookingStatus::Completed => $booking->completed_at = now(),
                default => null,
            };

            if (filled($note)) {
                $booking->admin_notes = trim(($booking->admin_notes ? $booking->admin_notes."\n" : '')
                    .now()->format('Y-m-d H:i').' — '.$to->getLabel().': '.$note);
            }

            $booking->save();

            $vehicle = $booking->vehicle;

            if ($to === BookingStatus::Active) {
                $vehicle->update(['status' => VehicleStatus::Rented]);
            }

            if ($to === BookingStatus::Completed && $vehicle->status === VehicleStatus::Rented) {
                $stillOut = $vehicle->bookings()
                    ->whereKeyNot($booking->getKey())
                    ->where('status', BookingStatus::Active)
                    ->exists();

                if (! $stillOut) {
                    $vehicle->update(['status' => VehicleStatus::Available]);
                }
            }

            return $booking;
        });

        // Only after the change is committed: tell the customer (e-mail and/or SMS).
        if (in_array($to, BookingStatusChanged::NOTIFIES, true)) {
            Notify::customer($booking, new BookingStatusChanged($booking));
        }

        return $booking;
    }
}
