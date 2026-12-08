<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Immutable price breakdown for a rental. All money values are ETB, rounded to 2 decimals.
 */
final readonly class RentalQuote
{
    public function __construct(
        public CarbonImmutable $pickupDate,
        public CarbonImmutable $returnDate,
        public int $days,
        public bool $withDriver,
        public float $dailyRate,        // effective per-day rate after weekly/monthly discount
        public float $baseDailyRate,    // the standard daily rate, for showing savings
        public float $driverDailyRate,
        public float $rentalTotal,
        public float $driverTotal,
        public float $total,
        public float $depositAmount,
        public string $rateTier,        // daily | weekly | monthly
    ) {}

    public function savings(): float
    {
        return round(($this->baseDailyRate - $this->dailyRate) * $this->days, 2);
    }

    public function toArray(): array
    {
        return [
            'pickup_date' => $this->pickupDate->toDateString(),
            'return_date' => $this->returnDate->toDateString(),
            'days' => $this->days,
            'with_driver' => $this->withDriver,
            'daily_rate' => $this->dailyRate,
            'driver_daily_rate' => $this->driverDailyRate,
            'rental_total' => $this->rentalTotal,
            'driver_total' => $this->driverTotal,
            'total' => $this->total,
            'deposit_amount' => $this->depositAmount,
        ];
    }
}
