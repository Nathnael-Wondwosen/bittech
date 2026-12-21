<?php

use App\Models\Service;
use App\Support\SiteCache;
use Illuminate\Database\Migrations\Migration;

/** The Import & Logistics cover becomes the Port of Djibouti, unless the admin has uploaded their own. */
return new class extends Migration
{
    /** The coffee-trucks photo it replaces. */
    private const OLD_COVER = '1b7524e45073c3e317ce7a526f2aa80c';

    public function up(): void
    {
        $service = Service::where('slug', 'import-and-logistics')->first();
        $cover = $service?->getFirstMedia(Service::MEDIA_COVER);

        if ($cover && is_file($cover->getPath()) && md5_file($cover->getPath()) === self::OLD_COVER) {
            $service->addMedia(public_path('images/services/import-logistics.jpg'))
                ->preservingOriginal()
                ->usingName($service->title)
                ->toMediaCollection(Service::MEDIA_COVER);

            SiteCache::flush();
        }
    }

    public function down(): void
    {
        //
    }
};
