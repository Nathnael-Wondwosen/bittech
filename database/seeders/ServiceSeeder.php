<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/** The four core business sectors from the requirements document. Editable in the admin. */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'title' => 'Car Rent & Vehicle Sales',
                'slug' => 'car-rent-and-vehicle-sales',
                'icon' => 'heroicon-o-truck',
                'summary' => 'Daily, weekly and monthly rentals of SUVs, sedans, pickups and commercial vehicles — with or without a driver — plus quality vehicles for sale.',
                'description' => '<p>Our fleet is maintained to a high standard and ready for city trips, field work, events and long-distance travel across Ethiopia. Choose self-drive or add a professional driver, and enjoy lower daily rates on weekly and monthly rentals.</p>',
                'highlights' => ['Self-drive or with a professional driver', 'Weekly & monthly discounts', 'Corporate and NGO fleet contracts', 'Vehicles available for purchase'],
            ],
            [
                'title' => 'Import & Logistics',
                'slug' => 'import-and-logistics',
                'icon' => 'heroicon-o-globe-alt',
                'summary' => 'End-to-end sourcing, import handling and delivery so your goods arrive on time and in order.',
                'description' => '<p>We support businesses with sourcing, documentation, customs coordination and inland delivery, keeping you informed at every step.</p>',
                'highlights' => ['Product sourcing', 'Import documentation & customs coordination', 'Inland transport and delivery'],
            ],
            [
                'title' => 'Industry Plant',
                'slug' => 'industry-plant',
                'icon' => 'heroicon-o-building-office-2',
                'summary' => 'Supply and support for industrial plant, machinery and equipment projects.',
                'description' => '<p>From identifying the right equipment to coordinating supply and installation partners, we help industrial projects get up and running.</p>',
                'highlights' => ['Machinery & equipment supply', 'Project coordination', 'After-sales support partners'],
            ],
            [
                'title' => 'Investment Consultancy',
                'slug' => 'investment-consultancy',
                'icon' => 'heroicon-o-presentation-chart-line',
                'summary' => 'Practical guidance for local and foreign investors entering or expanding in the Ethiopian market.',
                'description' => '<p>We help investors understand opportunities, requirements and processes in Ethiopia, and connect them with the right partners.</p>',
                'highlights' => ['Market entry guidance', 'Feasibility & opportunity assessment', 'Licensing & partner introductions'],
            ],
        ];

        foreach ($services as $i => $service) {
            Service::updateOrCreate(['slug' => $service['slug']], [...$service, 'sort_order' => $i + 1, 'is_active' => true]);
        }
    }
}
