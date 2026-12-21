<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Support\SectorContent;
use Illuminate\Database\Seeder;

/** The four core business sectors from the requirements document. Editable in the admin. */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'title' => 'Industry Plant',
                'slug' => 'industry-plant',
                'icon' => 'heroicon-o-building-office-2',
                'summary' => 'Machinery procurement and installation, plant operations and maintenance, and automation for industrial projects.',
                'description' => '<p>From identifying the right equipment to coordinating supply and installation partners, we help industrial projects get up and running.</p>',
                'highlights' => ['Machinery procurement & installation', 'Plant operations & maintenance', 'Automation & workflow optimization'],
            ],
            [
                'title' => 'Investment Consultancy',
                'slug' => 'investment-consultancy',
                'icon' => 'heroicon-o-presentation-chart-line',
                'summary' => 'Feasibility studies, licensing and joint-venture advisory for local and foreign investors in the Ethiopian market.',
                'description' => '<p>We help investors understand opportunities, requirements and processes in Ethiopia, and connect them with the right partners.</p>',
                'highlights' => ['Market entry & feasibility studies', 'Regulatory navigation & licensing', 'Joint-venture structuring & advisory'],
            ],
            [
                'title' => 'Import & Logistics',
                'slug' => 'import-and-logistics',
                'icon' => 'heroicon-o-globe-alt',
                'summary' => 'Global supply chain management, capital goods and equipment import, customs clearance and distribution.',
                'description' => '<p>We support businesses with sourcing, documentation, customs coordination and inland delivery, keeping you informed at every step.</p>',
                'highlights' => ['Global supply chain management', 'Capital goods & equipment import', 'Customs clearance & distribution'],
            ],
            [
                'title' => 'Car Rent & Vehicle Sales',
                'slug' => 'car-rent-and-vehicle-sales',
                'icon' => 'heroicon-o-truck',
                'summary' => 'Short and long-term car rental, vehicle import and sales, and fleet leasing with scheduled maintenance, with or without a driver.',
                'description' => '<p>Our fleet is maintained to a high standard and ready for city trips, field work, events and long-distance travel across Ethiopia. Choose self-drive or add a professional driver, and enjoy lower daily rates on weekly and monthly rentals.</p>',
                'highlights' => ['Short & long-term corporate car rentals', 'Import & sales of commercial & passenger vehicles', 'Fleet leasing & scheduled maintenance', 'Self-drive or with a professional driver'],
            ],
        ];

        foreach ($services as $i => $service) {
            Service::updateOrCreate(['slug' => $service['slug']], [...$service, ...SectorContent::for($service['slug']), 'sort_order' => $i + 1, 'is_active' => true]);
        }
    }
}
