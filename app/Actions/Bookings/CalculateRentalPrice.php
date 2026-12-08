<?php

namespace App\Actions\Bookings;

use App\Models\Vehicle;
use App\Support\RentalQuote;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Single source of truth for rental pricing. Used by the booking page (live total)
 * and by CreateBooking (server-side, authoritative). Never trust a price from the browser.
 *
 * Rules:
 *  - Days are counted as calendar days between pickup and return; same-day return = 1 day.
 *  - 30+ days uses monthly_rate (per day) if set, 7+ days uses weekly_rate (per day) if set,
 *    otherwise daily_rate.
 *  - Driver cost = driver_daily_rate x days, when the customer asks for one or the vehicle requires one.
 */
class CalculateRentalPrice
{
    public const MAX_DAYS = 365;

    public function __invoke(Vehicle $vehicle, CarbonInterface $pickup, CarbonInterface $return, bool $withDriver = false): RentalQuote
    {
        $pickup = CarbonImmutable::parse($pickup)->startOfDay();
        $return = CarbonImmutable::parse($return)->startOfDay();

        if ($return->lt($pickup)) {
            throw new InvalidArgumentException('Return date must be on or after the pickup date.');
        }

        if ($vehicle->daily_rate === null) {
            throw new InvalidArgumentException('This vehicle has no rental rate.');
        }

        $days = max(1, (int) $pickup->diffInDays($return));

        if ($days > self::MAX_DAYS) {
            throw new InvalidArgumentException('Rentals longer than a year must be arranged with our office.');
        }

        $baseRate = (float) $vehicle->daily_rate;
        [$rate, $tier] = match (true) {
            $days >= 30 && $vehicle->monthly_rate !== null => [(float) $vehicle->monthly_rate, 'monthly'],
            $days >= 7 && $vehicle->weekly_rate !== null => [(float) $vehicle->weekly_rate, 'weekly'],
            default => [$baseRate, 'daily'],
        };

        $withDriver = $withDriver || $vehicle->driver_required;
        $driverRate = $withDriver ? (float) ($vehicle->driver_daily_rate ?? 0) : 0.0;

        $rentalTotal = round($rate * $days, 2);
        $driverTotal = round($driverRate * $days, 2);

        return new RentalQuote(
            pickupDate: $pickup,
            returnDate: $return,
            days: $days,
            withDriver: $withDriver,
            dailyRate: $rate,
            baseDailyRate: $baseRate,
            driverDailyRate: $driverRate,
            rentalTotal: $rentalTotal,
            driverTotal: $driverTotal,
            total: round($rentalTotal + $driverTotal, 2),
            depositAmount: (float) $vehicle->deposit_amount,
            rateTier: $tier,
        );
    }
}
