<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\VehicleUnavailableException;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Changes the dates, car or driver of an open booking and re-prices it.
 * A car that is already out keeps its car, pickup date and driver: only the return date moves.
 */
class RescheduleBooking
{
    public function __construct(private CalculateRentalPrice $calculate) {}

    /** @param  array{vehicle_id?:int|string|null, pickup_date?:?string, return_date:string, with_driver?:?bool}  $data */
    public function __invoke(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            Booking::query()->whereKey($booking->getKey())->lockForUpdate()->value('id');
            $booking->refresh();

            if (! in_array($booking->status, BookingStatus::blocking(), true)) {
                throw new InvalidArgumentException("A {$booking->status->getLabel()} booking can no longer be changed.");
            }

            $out = $booking->status === BookingStatus::Active;
            $vehicleId = $out ? $booking->vehicle_id : (int) ($data['vehicle_id'] ?? $booking->vehicle_id);
            $pickup = CarbonImmutable::parse($out ? $booking->pickup_date : ($data['pickup_date'] ?? $booking->pickup_date))->startOfDay();
            $return = CarbonImmutable::parse($data['return_date'])->startOfDay();
            $withDriver = (bool) ($out ? $booking->with_driver : ($data['with_driver'] ?? $booking->with_driver));
            $sameCar = $vehicleId === $booking->vehicle_id;

            if (! $pickup->isSameDay($booking->pickup_date) && $pickup->isBefore(today())) {
                throw new InvalidArgumentException('The new pickup date cannot be in the past.');
            }

            $vehicle = Vehicle::withTrashed()->whereKey($vehicleId)->lockForUpdate()->firstOrFail();

            if (! $sameCar && (! $vehicle->is_published || ! $vehicle->listing_type->isForRent() || ! $vehicle->status->isBookable())) {
                throw new VehicleUnavailableException($vehicle, $pickup, $return);
            }

            if ($vehicle->bookings()->whereKeyNot($booking->getKey())->overlapping($pickup, $return)->exists()) {
                throw new VehicleUnavailableException($vehicle, $pickup, $return);
            }

            $quote = ($this->calculate)($vehicle, $pickup, $return, $withDriver);
            $before = $this->describe($booking);

            $booking->fill([...$quote->toArray(), 'vehicle_id' => $vehicle->getKey()]);
            // The deposit already agreed stays unless the car itself changes.
            if ($sameCar) {
                $booking->deposit_amount = $booking->getOriginal('deposit_amount');
            }
            $booking->setRelation('vehicle', $vehicle);
            $booking->addNote("Changed from {$before} to {$this->describe($booking)}");
            $booking->save();

            return $booking;
        });
    }

    private function describe(Booking $booking): string
    {
        return "{$booking->vehicle?->name}, {$booking->pickup_date->format('M j')} to {$booking->return_date->format('M j')}, ".number_format((float) $booking->total).' ETB';
    }
}
