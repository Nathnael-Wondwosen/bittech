<?php

use App\Models\Service;
use App\Models\Setting;
use App\Support\SiteCache;
use App\Support\Theme\Theme;
use Illuminate\Database\Migrations\Migration;

/**
 * Moves an existing site from the car-rental wording to the company profile.
 * Only values still equal to the old defaults are changed: anything edited in the admin is kept.
 * On a new install there is nothing to change (the seeders already use the new content).
 */
return new class extends Migration
{
    /** key => [old default, new] */
    private const SETTINGS = [
        'tagline' => [
            'Reliable cars. Simple booking. Trusted partner.',
            'Industry. Investment. Import. Mobility.',
        ],
        'hero_title' => [
            'BitTech Car Rental',
            'Your partner for growth in',
        ],
        'hero_script' => [
            'Drive with confidence',
            'East Africa',
        ],
        'hero_subtitle' => [
            'Well-maintained SUVs, sedans, pickups and commercial vehicles — with or without a driver. Book in under a minute.',
            'Industrial plant, investment consultancy, import & logistics, and car rental & vehicle sales from one Addis Ababa company.',
        ],
        'about' => [
            'Bittech General Trading P.L.C. is an Addis Ababa based company working across industry plant, investment consultancy, import & logistics, and car rental & vehicle sales. We combine local knowledge with dependable service to help individuals, businesses and organisations move forward.',
            'Bittech General Trading P.L.C. is a multi-sector commercial enterprise headquartered in Addis Ababa, Ethiopia. We deliver industrial, technological, commercial and advisory solutions to accelerate growth and operational efficiency across East Africa.',
        ],
        'vision' => [
            'To be a leading, trusted trading and mobility partner in Ethiopia.',
            'To be a premier driver of industrial expansion, trade efficiency, and technological integration across Ethiopia and the broader region.',
        ],
        'mission' => [
            'To deliver dependable vehicles and business services with transparency, fair pricing and responsive customer care.',
            'To empower public, non-governmental, and commercial entities through sustainable engineering, strategic trade, investment advisory, and digital transformation.',
        ],
    ];

    /** slug => fields as [old default, new]; cover is [file name, checksum of the old stock photo] */
    private const SERVICES = [
        'car-rent-and-vehicle-sales' => [
            'summary' => [
                'Daily, weekly and monthly rentals of SUVs, sedans, pickups and commercial vehicles — with or without a driver — plus quality vehicles for sale.',
                'Short and long-term car rental, vehicle import and sales, and fleet leasing with scheduled maintenance, with or without a driver.',
            ],
            'highlights' => [
                ['Self-drive or with a professional driver', 'Weekly & monthly discounts', 'Corporate and NGO fleet contracts', 'Vehicles available for purchase'],
                ['Short & long-term corporate car rentals', 'Import & sales of commercial & passenger vehicles', 'Fleet leasing & scheduled maintenance', 'Self-drive or with a professional driver'],
            ],
            'cover' => ['car-rent-sales', '43286d21ea0fb7479c79c841befe8349'],
        ],
        'import-and-logistics' => [
            'summary' => [
                'End-to-end sourcing, import handling and delivery so your goods arrive on time and in order.',
                'Global supply chain management, capital goods and equipment import, customs clearance and distribution.',
            ],
            'highlights' => [
                ['Product sourcing', 'Import documentation & customs coordination', 'Inland transport and delivery'],
                ['Global supply chain management', 'Capital goods & equipment import', 'Customs clearance & distribution'],
            ],
            'cover' => ['import-logistics', '95e9e522c55a9a0cf76df7bbb9a5a990'],
        ],
        'industry-plant' => [
            'summary' => [
                'Supply and support for industrial plant, machinery and equipment projects.',
                'Machinery procurement and installation, plant operations and maintenance, and automation for industrial projects.',
            ],
            'highlights' => [
                ['Machinery & equipment supply', 'Project coordination', 'After-sales support partners'],
                ['Machinery procurement & installation', 'Plant operations & maintenance', 'Automation & workflow optimization'],
            ],
            'cover' => ['industry-plant', '16842816f425e0601213905916103f9f'],
        ],
        'investment-consultancy' => [
            'summary' => [
                'Practical guidance for local and foreign investors entering or expanding in the Ethiopian market.',
                'Feasibility studies, licensing and joint-venture advisory for local and foreign investors in the Ethiopian market.',
            ],
            'highlights' => [
                ['Market entry guidance', 'Feasibility & opportunity assessment', 'Licensing & partner introductions'],
                ['Market entry & feasibility studies', 'Regulatory navigation & licensing', 'Joint-venture structuring & advisory'],
            ],
            'cover' => ['investment-consultancy', '49f2d937e8a715db42b1e0468433761b'],
        ],
    ];

    /** The profile's sector order, replacing the car-rental-first order: slug => [old position, new]. */
    private const ORDER = [
        'industry-plant' => [3, 1],
        'investment-consultancy' => [4, 2],
        'import-and-logistics' => [2, 3],
        'car-rent-and-vehicle-sales' => [1, 4],
    ];

    public function up(): void
    {
        // Only when nobody has rearranged the sectors in the admin.
        $current = Service::whereIn('slug', array_keys(self::ORDER))->pluck('sort_order', 'slug');
        if (collect(self::ORDER)->every(fn (array $order, string $slug) => ($current[$slug] ?? null) === $order[0])) {
            foreach (self::ORDER as $slug => [, $new]) {
                Service::where('slug', $slug)->first()->update(['sort_order' => $new]);
            }
        }

        foreach (self::SETTINGS as $key => [$old, $new]) {
            $setting = Setting::where('key', $key)->first();
            if ($setting?->value === $old) {
                $setting->update(['value' => $new]);
            }
        }

        foreach (self::SERVICES as $slug => $fields) {
            if (! $service = Service::where('slug', $slug)->first()) {
                continue;
            }

            foreach (['summary', 'highlights'] as $field) {
                [$old, $new] = $fields[$field];
                if ($service->{$field} === $old) {
                    $service->{$field} = $new;
                }
            }
            $service->save();

            [$file, $checksum] = $fields['cover'];
            $cover = $service->getFirstMedia(Service::MEDIA_COVER);
            if ($cover && is_file($cover->getPath()) && md5_file($cover->getPath()) === $checksum) {
                $service->addMedia(public_path("images/services/{$file}.jpg"))
                    ->preservingOriginal()
                    ->usingName($service->title)
                    ->toMediaCollection(Service::MEDIA_COVER);
            }
        }

        // The vehicle search moves from the hero to the car rental section (still a switch in Appearance).
        $theme = Setting::where('key', Theme::SETTING_KEY)->first();
        if (is_array($theme?->value)) {
            $theme->update(['value' => [...$theme->value, 'heroSearch' => false]]);
        }

        Theme::flush();
        SiteCache::flush();
    }

    /** Content changes are not undone: the old wording can be typed back in the admin. */
    public function down(): void {}
};
