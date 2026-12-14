<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\BookingStatusChart;
use App\Filament\Widgets\OccupancyForecast;
use App\Filament\Widgets\RecentActivity;
use App\Filament\Widgets\RevenueByCategory;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\TodayBoard;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class]);
    }

    private function user(UserRole $role = UserRole::Admin): User
    {
        $user = User::factory()->create(['name' => 'Selam Bekele']);
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    private function booking(BookingStatus $status, int $from, int $to, array $extra = []): Booking
    {
        return Booking::factory()->create([
            'status' => $status,
            'pickup_date' => today()->addDays($from),
            'return_date' => today()->addDays($to),
            'days' => max(1, $to - $from),
            ...$extra,
        ]);
    }

    public function test_today_board_counts_the_days_movements(): void
    {
        $this->actingAs($this->user());

        $this->booking(BookingStatus::Confirmed, 0, 3);             // going out
        $this->booking(BookingStatus::Pending, 0, 2);               // going out, not confirmed
        $this->booking(BookingStatus::Active, -4, 0);               // coming back
        $this->booking(BookingStatus::Active, -6, -2);              // late return
        $this->booking(BookingStatus::Confirmed, -1, 5);            // never picked up
        $this->booking(BookingStatus::Cancelled, 0, 1);             // ignored

        Livewire::test(TodayBoard::class)
            ->assertSee('2 cars going out, 1 coming back today. 2 bookings are late.')
            ->assertSee('1 not confirmed yet')
            ->assertSee('Late return')
            ->assertSee('Not picked up')
            ->assertSee('2 days late');
    }

    public function test_today_board_has_a_calm_empty_state(): void
    {
        $this->actingAs($this->user());

        Livewire::test(TodayBoard::class)
            ->assertSee('No cars going out, none coming back today.')
            ->assertSee('A quiet day');
    }

    public function test_occupancy_forecast_shows_how_busy_the_fleet_will_be(): void
    {
        $this->actingAs($this->user());
        Vehicle::factory()->count(3)->create();
        $this->booking(BookingStatus::Confirmed, 0, 13);

        Livewire::test(OccupancyForecast::class)
            ->assertSee('busiest day 1 of 4 cars')   // the booking's own vehicle plus three
            ->set('filter', '30')
            ->assertSee('Average 12% booked');
    }

    public function test_status_chart_reports_the_acceptance_rate(): void
    {
        $this->actingAs($this->user());
        $this->booking(BookingStatus::Confirmed, 2, 4);
        $this->booking(BookingStatus::Completed, -9, -7);
        $this->booking(BookingStatus::Completed, -5, -3);
        $this->booking(BookingStatus::Cancelled, 3, 5);
        $this->booking(BookingStatus::Pending, 6, 8);

        Livewire::test(BookingStatusChart::class, ['pageFilters' => ['period' => 30]])
            ->assertSee('5 requests · 75% accepted');
    }

    public function test_revenue_chart_compares_with_a_year_earlier(): void
    {
        $this->actingAs($this->user());
        $this->booking(BookingStatus::Completed, -3, -1, ['total' => 20000]);
        Booking::factory()->create([
            'status' => BookingStatus::Completed, 'total' => 10000, 'days' => 2,
            'pickup_date' => today()->subYear()->subDays(3), 'return_date' => today()->subYear()->subDay(),
        ]);

        Livewire::test(RevenueChart::class)
            ->assertSee('+100% on a year earlier')
            ->set('filter', 'year')
            ->assertOk();
    }

    public function test_revenue_by_category_names_the_leader(): void
    {
        $this->actingAs($this->user());
        $this->booking(BookingStatus::Completed, -3, -1, ['total' => 30000]);

        Livewire::test(RevenueByCategory::class, ['pageFilters' => ['period' => 30]])
            ->assertSee('leads with 100%');
    }

    public function test_team_activity_is_for_administrators_only(): void
    {
        $admin = $this->user();
        Activity::record('status', $booking = $this->booking(BookingStatus::Confirmed, 1, 2), ['status' => ['pending', 'confirmed']], userId: $admin->id);

        $this->actingAs($admin);
        Livewire::test(RecentActivity::class)
            ->assertSee('Selam Bekele')
            ->assertSee('changed the status of booking '.$booking->reference)
            ->assertSee('Pending → Confirmed');

        $this->actingAs($this->user(UserRole::Staff));
        $this->assertFalse(RecentActivity::canView());
    }
}
