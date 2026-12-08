<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\LegalText;
use Illuminate\Database\Seeder;

/**
 * Default site settings. Values marked "TODO" are placeholders the client must
 * confirm and replace from Admin → Settings before launch.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company_name' => 'Bittech General Trading P.L.C.',
            'registration_no' => 'YK/AA/2/0014942/2014',
            'tagline' => 'Reliable cars. Simple booking. Trusted partner.',
            'hero_title' => 'BitTech Car Rental',
            'hero_subtitle' => 'Well-maintained SUVs, sedans, pickups and commercial vehicles — with or without a driver. Book in under a minute.',

            'phone' => '+251 900 000 000',          // TODO: real number
            'whatsapp' => '251900000000',           // TODO: digits only, for wa.me links
            'email' => 'info@example.com',          // TODO: real address
            'address' => 'Betel, Around Bicha Fok, Qafir Building, 5th Floor, Addis Ababa, Ethiopia',
            'opening_hours' => [
                ['days' => 'Monday – Friday', 'hours' => '8:30 AM – 5:30 PM'],
                ['days' => 'Saturday', 'hours' => '8:30 AM – 12:30 PM'],
                ['days' => 'Sunday', 'hours' => 'Closed'],
            ],
            'map_latitude' => 8.9806,               // TODO: exact pin for Qafir Building
            'map_longitude' => 38.7099,

            'about' => 'Bittech General Trading P.L.C. is an Addis Ababa based company working across industry plant, investment consultancy, import & logistics, and car rental & vehicle sales. We combine local knowledge with dependable service to help individuals, businesses and organisations move forward.',
            'vision' => 'To be a leading, trusted trading and mobility partner in Ethiopia.',
            'mission' => 'To deliver dependable vehicles and business services with transparency, fair pricing and responsive customer care.',

            'booking_notice' => 'A valid ID or passport and driving licence are required at pickup. A refundable security deposit may apply.',
            'social' => ['facebook' => null, 'telegram' => null, 'instagram' => null, 'linkedin' => null],

            'hero_script' => 'Drive with confidence',
            'hero_image' => null,
            'about_image' => null,
            'testimonials' => [],

            'terms' => LegalText::terms(),
            'privacy' => LegalText::privacy(),
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
