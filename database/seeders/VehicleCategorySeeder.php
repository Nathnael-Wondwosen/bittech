<?php

namespace Database\Seeders;

use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class VehicleCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'SUV', 'slug' => 'suv', 'description' => 'Comfort and ground clearance for city and country roads.'],
            ['name' => 'Sedan', 'slug' => 'sedan', 'description' => 'Economical and comfortable for city driving.'],
            ['name' => 'Pickup', 'slug' => 'pickup', 'description' => 'Tough double-cab pickups for work and field trips.'],
            ['name' => 'Commercial', 'slug' => 'commercial', 'description' => 'Minibuses and vans for groups and cargo.'],
        ];

        foreach ($categories as $i => $category) {
            VehicleCategory::updateOrCreate(['slug' => $category['slug']], [...$category, 'sort_order' => $i + 1]);
        }
    }
}
