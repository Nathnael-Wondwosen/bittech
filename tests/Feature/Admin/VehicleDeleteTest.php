<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Bookings\BookingExport;
use App\Filament\Resources\Vehicles\Pages\EditVehicle;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class]);

        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
        $this->actingAs($admin);
    }

    private function bookingFor(Vehicle $vehicle, BookingStatus $status, int $pickupDay, int $returnDay): Booking
    {
        return Booking::factory()->for($vehicle)->create([
            'status' => $status,
            'pickup_date' => today()->addDays($pickupDay),
            'return_date' => today()->addDays($returnDay),
        ]);
    }

    public function test_vehicle_with_upcoming_booking_cannot_be_trashed(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->bookingFor($vehicle, BookingStatus::Confirmed, 3, 5);

        $this->assertFalse($vehicle->delete());
        $this->assertFalse($vehicle->fresh()->trashed());
    }

    public function test_car_out_on_an_overdue_rental_cannot_be_trashed(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->bookingFor($vehicle, BookingStatus::Active, -6, -1);

        $this->assertFalse($vehicle->delete());
    }

    public function test_vehicle_with_only_finished_bookings_can_be_trashed(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->bookingFor($vehicle, BookingStatus::Completed, -10, -5);
        $this->bookingFor($vehicle, BookingStatus::Cancelled, 3, 5);

        $this->assertTrue($vehicle->delete());
        $this->assertTrue($vehicle->fresh()->trashed());
    }

    public function test_force_delete_keeps_booked_vehicle_and_its_photos(): void
    {
        Storage::fake('public');
        $vehicle = Vehicle::factory()->create();
        $vehicle->addMedia(UploadedFile::fake()->image('car.jpg', 600, 400))->toMediaCollection(Vehicle::MEDIA_GALLERY);
        $this->bookingFor($vehicle, BookingStatus::Completed, -10, -5);
        $vehicle->delete();

        $this->assertFalse($vehicle->forceDelete());

        $kept = Vehicle::withTrashed()->find($vehicle->id);
        $this->assertNotNull($kept);
        $this->assertCount(1, $kept->getMedia(Vehicle::MEDIA_GALLERY));
    }

    public function test_never_booked_vehicle_can_be_force_deleted(): void
    {
        $vehicle = Vehicle::factory()->create();
        $vehicle->delete();

        $this->assertTrue($vehicle->forceDelete());
        $this->assertNull(Vehicle::withTrashed()->find($vehicle->id));
    }

    public function test_delete_button_explains_why_the_vehicle_is_kept(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->bookingFor($vehicle, BookingStatus::Pending, 2, 4);

        Livewire::test(EditVehicle::class, ['record' => $vehicle->getRouteKey()])
            ->callAction('delete')
            ->assertNotified('Vehicle has open bookings');

        $this->assertFalse($vehicle->fresh()->trashed());
    }

    public function test_csv_export_keeps_every_row_past_the_first_batch(): void
    {
        // Ids ascending while pickup dates descend: the case where id-based batching used to skip rows.
        $vehicle = Vehicle::factory()->create();
        $start = today()->addDays(600);
        $rows = [];
        for ($i = 0; $i < 520; $i++) {
            $pickup = $start->copy()->subDays($i);
            $rows[] = [
                'reference' => sprintf('BT-EXP-%04d', $i), 'vehicle_id' => $vehicle->id,
                'customer_name' => 'Customer '.$i, 'customer_phone' => '0911000000',
                'pickup_date' => $pickup->toDateString(), 'return_date' => $pickup->toDateString(), 'days' => 1,
                'daily_rate' => 3000, 'rental_total' => 3000, 'total' => 3000,
                'status' => BookingStatus::Confirmed->value, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            Booking::insert($chunk);
        }

        $response = BookingExport::download(
            CarbonImmutable::parse($start)->subDays(600),
            CarbonImmutable::parse($start),
            [BookingStatus::Confirmed->value],
        );
        ob_start();
        $response->sendContent();
        $lines = array_filter(explode("\n", trim(ob_get_clean())));

        $this->assertCount(520 + 1, $lines, 'header + every booking');
        $this->assertStringContainsString('BT-EXP-0519', $lines[1], 'sorted by pickup date: earliest first');
    }
}
