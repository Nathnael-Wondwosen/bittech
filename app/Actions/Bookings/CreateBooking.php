<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\VehicleUnavailableException;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creates a pending booking request.
 *
 * Concurrency: the vehicle row is locked (SELECT ... FOR UPDATE) for the duration of the
 * transaction, so two customers submitting the same car for overlapping dates at the same
 * moment cannot both succeed.
 */
class CreateBooking
{
    public function __construct(private CalculateRentalPrice $calculate) {}

    /**
     * @param  array{customer_name:string, customer_phone:string, customer_email?:?string,
     *               pickup_date:string, return_date:string, with_driver?:bool,
     *               pickup_location?:?string, notes?:?string}  $data  validated input
     */
    public function __invoke(Vehicle $vehicle, array $data, ?string $ipAddress = null): Booking
    {
        $pickup = CarbonImmutable::parse($data['pickup_date']);
        $return = CarbonImmutable::parse($data['return_date']);

        return DB::transaction(function () use ($vehicle, $data, $pickup, $return, $ipAddress) {
            /** @var Vehicle $locked */
            $locked = Vehicle::query()->whereKey($vehicle->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->is_published || ! $locked->listing_type->isForRent() || ! $locked->isAvailableBetween($pickup, $return)) {
                throw new VehicleUnavailableException($locked, $pickup, $return);
            }

            $quote = ($this->calculate)($locked, $pickup, $return, (bool) ($data['with_driver'] ?? false));

            return Booking::create([
                ...$quote->toArray(),
                'reference' => $this->newReference(),
                'vehicle_id' => $locked->getKey(),
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'pickup_location' => $data['pickup_location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => BookingStatus::Pending,
                'ip_address' => $ipAddress,
            ]);
        });
    }

    /** Non-sequential, easy to read over the phone: BT-2612-K7Q4MX (no 0/O/1/I). */
    private function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'BT-'.now()->format('ym').'-'.$code;
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }
}
