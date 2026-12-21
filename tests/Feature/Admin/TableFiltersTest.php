<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Messages\Pages\ListMessages;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Filament hands the table query only to closure parameters named $query, so tabs and filters need exercising. */
class TableFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class]);

        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
        $this->actingAs($user);
    }

    public function test_every_booking_tab_lists_only_its_own_status(): void
    {
        $bookings = collect(BookingStatus::cases())->mapWithKeys(
            fn (BookingStatus $s) => [$s->value => Booking::factory()->create(['status' => $s])],
        );
        $tabs = [
            'pending' => BookingStatus::Pending,
            'upcoming' => BookingStatus::Confirmed,
            'active' => BookingStatus::Active,
            'completed' => BookingStatus::Completed,
            'cancelled' => BookingStatus::Cancelled,
        ];

        foreach ($tabs as $tab => $status) {
            Livewire::withQueryParams(['tab' => $tab])->test(ListBookings::class)
                ->assertCanSeeTableRecords([$bookings[$status->value]])
                ->assertCanNotSeeTableRecords($bookings->except($status->value));
        }
    }

    public function test_the_list_opens_on_what_needs_doing(): void
    {
        $waiting = Booking::factory()->create();
        $dueBack = Booking::factory()->create(['status' => BookingStatus::Active, 'pickup_date' => today()->subDays(3), 'return_date' => today()->subDay()]);
        $later = Booking::factory()->create(['status' => BookingStatus::Confirmed]);

        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$waiting, $dueBack])
            ->assertCanNotSeeTableRecords([$later])
            ->assertSee('1 day overdue')
            ->callTableAction('confirm', $waiting);

        $this->assertSame(BookingStatus::Confirmed, $waiting->refresh()->status);
    }

    public function test_dates_can_be_changed_unless_the_car_is_taken(): void
    {
        $booking = Booking::factory()->create(['pickup_date' => today()->addDay(), 'return_date' => today()->addDays(3), 'days' => 2]);
        Booking::factory()->create(['vehicle_id' => $booking->vehicle_id, 'pickup_date' => today()->addDays(10), 'return_date' => today()->addDays(12)]);
        $data = fn (int $until) => ['return_date' => today()->addDays($until)->toDateString()];

        Livewire::test(ListBookings::class)->callTableAction('reschedule', $booking, $data(5))->assertHasNoTableActionErrors();
        $booking->refresh();
        $this->assertSame(4, $booking->days);
        $this->assertStringContainsString('Changed from', $booking->admin_notes);

        Livewire::test(ListBookings::class)->callTableAction('reschedule', $booking, $data(11));
        $this->assertSame(4, $booking->refresh()->days);
    }

    public function test_local_phone_numbers_get_the_country_code_for_whatsapp(): void
    {
        $booking = Booking::factory()->make(['customer_phone' => '0911 22 33 44']);

        $this->assertStringStartsWith('https://wa.me/251911223344?', $booking->whatsappUrl());
    }

    public function test_message_and_activity_filters_run(): void
    {
        Livewire::test(ListMessages::class)->filterTable('read', true)->assertOk()->filterTable('read', false)->assertOk();
        Livewire::test(ListActivities::class)->filterTable('created_at', ['from' => today()->toDateString()])->assertOk();
    }
}
