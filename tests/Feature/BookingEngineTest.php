<?php

namespace Tests\Feature;

use App\Actions\Bookings\CalculateRentalPrice;
use App\Actions\Bookings\CreateBooking;
use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\VehicleUnavailableException;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    private function book(Vehicle $vehicle, int $fromDay, int $toDay, bool $driver = false)
    {
        return app(CreateBooking::class)($vehicle, [
            'customer_name' => 'Abebe Kebede',
            'customer_phone' => '0911000000',
            'pickup_date' => today()->addDays($fromDay)->toDateString(),
            'return_date' => today()->addDays($toDay)->toDateString(),
            'with_driver' => $driver,
        ]);
    }

    public function test_daily_price_with_driver(): void
    {
        $vehicle = Vehicle::factory()->create(['daily_rate' => 3000, 'driver_daily_rate' => 1000]);

        $quote = app(CalculateRentalPrice::class)($vehicle, today()->addDay(), today()->addDays(4), true);

        $this->assertSame(3, $quote->days);
        $this->assertSame('daily', $quote->rateTier);
        $this->assertSame(9000.0, $quote->rentalTotal);
        $this->assertSame(3000.0, $quote->driverTotal);
        $this->assertSame(12000.0, $quote->total);
    }

    public function test_same_day_return_counts_as_one_day(): void
    {
        $vehicle = Vehicle::factory()->create();

        $quote = app(CalculateRentalPrice::class)($vehicle, today(), today());

        $this->assertSame(1, $quote->days);
    }

    public function test_weekly_and_monthly_tiers(): void
    {
        $vehicle = Vehicle::factory()->create(['daily_rate' => 3000, 'weekly_rate' => 2700, 'monthly_rate' => 2400]);
        $calc = app(CalculateRentalPrice::class);

        $this->assertSame('weekly', $calc($vehicle, today(), today()->addDays(7))->rateTier);
        $this->assertSame('monthly', $calc($vehicle, today(), today()->addDays(30))->rateTier);
        $this->assertSame(2400.0 * 30, $calc($vehicle, today(), today()->addDays(30))->total);
    }

    public function test_driver_required_vehicle_always_adds_driver(): void
    {
        $vehicle = Vehicle::factory()->create(['driver_required' => true, 'driver_daily_rate' => 1500]);

        $quote = app(CalculateRentalPrice::class)($vehicle, today(), today()->addDays(2), withDriver: false);

        $this->assertTrue($quote->withDriver);
        $this->assertSame(3000.0, $quote->driverTotal);
    }

    public function test_return_before_pickup_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(CalculateRentalPrice::class)(Vehicle::factory()->create(), today()->addDays(3), today()->addDay());
    }

    public function test_booking_snapshots_the_server_price(): void
    {
        $vehicle = Vehicle::factory()->create(['daily_rate' => 3000]);

        $booking = $this->book($vehicle, 1, 3);
        $vehicle->update(['daily_rate' => 9999]);

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('6000.00', $booking->fresh()->total);
        $this->assertMatchesRegularExpression('/^BT-\d{4}-[A-Z2-9]{6}$/', $booking->reference);
    }

    public function test_overlapping_booking_is_blocked(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->book($vehicle, 5, 8);

        $this->expectException(VehicleUnavailableException::class);
        $this->book($vehicle, 7, 10);
    }

    public function test_non_overlapping_booking_is_allowed(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->book($vehicle, 5, 8);

        $this->assertNotNull($this->book($vehicle, 9, 12));
    }

    public function test_cancelled_booking_frees_the_dates(): void
    {
        $vehicle = Vehicle::factory()->create();
        $first = $this->book($vehicle, 5, 8);
        app(TransitionBooking::class)($first, BookingStatus::Cancelled);

        $this->assertNotNull($this->book($vehicle, 5, 8));
    }

    public function test_vehicle_in_maintenance_cannot_be_booked(): void
    {
        $vehicle = Vehicle::factory()->maintenance()->create();

        $this->expectException(VehicleUnavailableException::class);
        $this->book($vehicle, 1, 2);
    }

    public function test_unpublished_vehicle_cannot_be_booked(): void
    {
        $vehicle = Vehicle::factory()->create(['is_published' => false]);

        $this->expectException(VehicleUnavailableException::class);
        $this->book($vehicle, 1, 2);
    }

    public function test_workflow_updates_vehicle_status(): void
    {
        $vehicle = Vehicle::factory()->create();
        $booking = $this->book($vehicle, 0, 2);
        $transition = app(TransitionBooking::class);

        $transition($booking, BookingStatus::Confirmed);
        $this->assertNotNull($booking->confirmed_at);

        $transition($booking, BookingStatus::Active);
        $this->assertSame(VehicleStatus::Rented, $vehicle->fresh()->status);

        $transition($booking, BookingStatus::Completed);
        $this->assertSame(VehicleStatus::Available, $vehicle->fresh()->status);
        $this->assertNotNull($booking->completed_at);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $booking = $this->book(Vehicle::factory()->create(), 1, 2);

        $this->expectException(InvalidArgumentException::class);
        app(TransitionBooking::class)($booking, BookingStatus::Completed); // pending → completed is not allowed
    }
}
