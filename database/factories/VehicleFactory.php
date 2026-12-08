<?php

namespace Database\Factories;

use App\Enums\FuelType;
use App\Enums\ListingType;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_category_id' => VehicleCategory::query()->orderBy('id')->value('id')
                ?? VehicleCategory::create(['name' => 'SUV', 'slug' => 'suv'])->id,
            'make' => fake()->randomElement(['Toyota', 'Hyundai', 'Nissan', 'Isuzu']),
            'model' => fake()->unique()->bothify('Model ??-##'),
            'year' => fake()->numberBetween(2016, 2025),
            'transmission' => Transmission::Automatic,
            'fuel_type' => FuelType::Petrol,
            'seats' => 5,
            'listing_type' => ListingType::Rent,
            'daily_rate' => 3000,
            'weekly_rate' => 2700,
            'monthly_rate' => 2400,
            'driver_daily_rate' => 1000,
            'deposit_amount' => 5000,
            'status' => VehicleStatus::Available,
            'is_published' => true,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(['status' => VehicleStatus::Maintenance]);
    }
}
