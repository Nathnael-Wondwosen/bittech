<?php

use App\Models\Service;
use App\Support\SectorContent;
use App\Support\SiteCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Stock covers shipped just before the Ethiopian photos: slug => [file name, checksum]. */
    private const COVERS = [
        'industry-plant' => ['industry-plant', 'ee821b310ab44c06d37b20089e2d71a1'],
        'investment-consultancy' => ['investment-consultancy', 'e25446635c2c844b883a172cc6208756'],
        'import-and-logistics' => ['import-logistics', '63041aa46b8ffb5bd0df97b6b271dd9a'],
        'car-rent-and-vehicle-sales' => ['car-rent-sales', 'f7a75b8646ad6029806d7ea4019912ad'],
    ];

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            foreach (SectorContent::FIELDS as $field) {
                $table->json($field)->nullable();
            }
        });

        foreach (Service::all() as $service) {
            $service->fill(SectorContent::for($service->slug))->save();

            [$file, $checksum] = self::COVERS[$service->slug] ?? [null, null];
            $cover = $service->getFirstMedia(Service::MEDIA_COVER);
            if ($file && $cover && is_file($cover->getPath()) && md5_file($cover->getPath()) === $checksum) {
                $service->addMedia(public_path("images/services/{$file}.jpg"))
                    ->preservingOriginal()
                    ->usingName($service->title)
                    ->toMediaCollection(Service::MEDIA_COVER);
            }
        }

        SiteCache::flush();
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn(SectorContent::FIELDS));
    }
};
