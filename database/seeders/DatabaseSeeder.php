<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Model events stay ON here: slugs and cache invalidation rely on them.
     */
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            VehicleCategorySeeder::class,
            ServiceSeeder::class,
            AdminUserSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(DemoVehicleSeeder::class);
        }

        // Starting photos for services (and demo vehicles) that have none; never replaces uploads.
        $this->command?->call('site:stock-photos');
    }
}
