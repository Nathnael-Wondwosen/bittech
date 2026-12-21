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
            'registration_no' => 'YK/AA/2/0014942/2014',
            'tagline' => 'Industry. Investment. Import. Mobility.',
            'hero_title' => 'Your partner for growth in',
            'hero_subtitle' => 'Industrial plant, investment consultancy, import & logistics, and car rental & vehicle sales from one Addis Ababa company.',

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

            'about' => 'Bittech General Trading P.L.C. is a multi-sector commercial enterprise headquartered in Addis Ababa, Ethiopia. We deliver industrial, technological, commercial and advisory solutions to accelerate growth and operational efficiency across East Africa.',
            'vision' => 'To be a premier driver of industrial expansion, trade efficiency, and technological integration across Ethiopia and the broader region.',
            'mission' => 'To empower public, non-governmental, and commercial entities through sustainable engineering, strategic trade, investment advisory, and digital transformation.',

            'booking_notice' => 'A valid ID or passport and driving licence are required at pickup. A refundable security deposit may apply.',
            'social' => ['facebook' => null, 'telegram' => null, 'instagram' => null, 'linkedin' => null],

            'hero_script' => 'East Africa',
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
