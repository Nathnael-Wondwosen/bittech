<?php

namespace Database\Seeders;

use App\Enums\FuelType;
use App\Enums\ListingType;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

/**
 * DEMO DATA ONLY — sample fleet and placeholder ETB prices for development.
 * Runs only in the local environment (see DatabaseSeeder). The client enters the real fleet in the admin.
 */
class DemoVehicleSeeder extends Seeder
{
    public function run(): void
    {
        $cat = VehicleCategory::pluck('id', 'slug');

        $common = ['Air conditioning', 'Bluetooth / USB', 'Power steering', 'Insurance included'];

        $fleet = [
            ['suv', 'Toyota', 'Land Cruiser Prado', 2021, Transmission::Automatic, FuelType::Diesel, 7, 9500, 8500, 7500, true],
            ['suv', 'Toyota', 'RAV4', 2022, Transmission::Automatic, FuelType::Petrol, 5, 6500, 5800, 5200, true],
            ['suv', 'Hyundai', 'Tucson', 2021, Transmission::Automatic, FuelType::Petrol, 5, 6000, 5400, 4800, false],
            ['sedan', 'Toyota', 'Corolla', 2020, Transmission::Automatic, FuelType::Petrol, 5, 3500, 3150, 2800, true],
            ['sedan', 'Toyota', 'Yaris', 2019, Transmission::Manual, FuelType::Petrol, 5, 2800, 2500, 2200, false],
            ['sedan', 'Hyundai', 'Elantra', 2021, Transmission::Automatic, FuelType::Petrol, 5, 3800, 3400, 3000, false],
            ['pickup', 'Toyota', 'Hilux Double Cab', 2022, Transmission::Manual, FuelType::Diesel, 5, 7000, 6300, 5600, true],
            ['pickup', 'Isuzu', 'D-Max', 2020, Transmission::Manual, FuelType::Diesel, 5, 6200, 5600, 5000, false],
            ['commercial', 'Toyota', 'HiAce', 2019, Transmission::Manual, FuelType::Diesel, 14, 7500, 6800, 6000, true],
            ['commercial', 'Toyota', 'Coaster', 2018, Transmission::Manual, FuelType::Diesel, 29, 12000, 10800, 9600, false],
        ];

        foreach ($fleet as $i => [$slug, $make, $model, $year, $transmission, $fuel, $seats, $daily, $weekly, $monthly, $featured]) {
            Vehicle::updateOrCreate(
                ['make' => $make, 'model' => $model, 'year' => $year],
                [
                    'vehicle_category_id' => $cat[$slug],
                    'transmission' => $transmission,
                    'fuel_type' => $fuel,
                    'seats' => $seats,
                    'doors' => 4,
                    'luggage' => $seats > 7 ? 6 : 3,
                    'features' => $common,
                    'description' => "The {$make} {$model} is a dependable choice, regularly serviced and cleaned before every rental.",
                    'listing_type' => ListingType::Rent,
                    'daily_rate' => $daily,
                    'weekly_rate' => $weekly,
                    'monthly_rate' => $monthly,
                    'driver_daily_rate' => 1200,
                    'driver_required' => $slug === 'commercial',
                    'deposit_amount' => $daily * 2,
                    'status' => VehicleStatus::Available,
                    'is_featured' => $featured,
                    'is_published' => true,
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
