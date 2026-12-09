<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Vehicle;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StockPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_bundled_photos_are_attached_only_where_missing(): void
    {
        Storage::fake('public');
        $this->seed([VehicleCategorySeeder::class, ServiceSeeder::class]);

        $hilux = Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'Hilux Double Cab']);
        $dmax = Vehicle::factory()->create(['make' => 'Isuzu', 'model' => 'D-Max']);
        $unknown = Vehicle::factory()->create(['make' => 'Lada', 'model' => 'Niva']);

        $this->artisan('site:stock-photos')->assertSuccessful();

        $this->assertCount(2, $hilux->fresh()->getMedia(Vehicle::MEDIA_GALLERY), 'hilux.jpg and hilux-2.jpg');
        $this->assertSame('hilux.jpg', $hilux->fresh()->getFirstMedia(Vehicle::MEDIA_GALLERY)->file_name, 'main photo first');
        $this->assertCount(1, $dmax->fresh()->getMedia(Vehicle::MEDIA_GALLERY));
        $this->assertCount(0, $unknown->fresh()->getMedia(Vehicle::MEDIA_GALLERY));
        Service::all()->each(fn (Service $s) => $this->assertTrue($s->hasMedia(Service::MEDIA_COVER), $s->title));

        // Running again changes nothing, and the library files stay in place.
        $this->artisan('site:stock-photos')->expectsOutput('0 photo(s) attached.')->assertSuccessful();
        $this->assertFileExists(public_path('images/fleet/hilux.jpg'));
    }
}
