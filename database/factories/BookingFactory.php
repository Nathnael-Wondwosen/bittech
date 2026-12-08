<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $pickup = today()->addDays(fake()->numberBetween(1, 20));
        $days = fake()->numberBetween(1, 6);

        return [
            'reference' => 'BT-TEST-'.Str::upper(Str::random(6)),
            'vehicle_id' => Vehicle::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => '09'.fake()->numerify('########'),
            'pickup_date' => $pickup,
            'return_date' => $pickup->copy()->addDays($days),
            'days' => $days,
            'daily_rate' => 3000,
            'rental_total' => 3000 * $days,
            'total' => 3000 * $days,
            'status' => BookingStatus::Pending,
        ];
    }
}
