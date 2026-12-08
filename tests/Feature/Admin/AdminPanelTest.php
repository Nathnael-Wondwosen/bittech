<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\VehicleCategories\VehicleCategoryResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class, ServiceSeeder::class]);
    }

    private function user(UserRole $role = UserRole::Admin, bool $active = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => $active])->save();

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/admin/login')->assertSee('Forgot password');
        $this->get('/admin/password-reset/request')->assertOk();
    }

    public function test_profile_offers_two_step_login(): void
    {
        $this->actingAs($this->user(UserRole::Staff)->fresh())
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Authenticator app');
    }

    public function test_inactive_staff_cannot_enter_panel(): void
    {
        $this->actingAs($this->user(UserRole::Staff, active: false))
            ->get('/admin')
            ->assertForbidden();
    }

    public static function adminPages(): array
    {
        return [
            'dashboard' => [fn () => '/admin'],
            'vehicles' => [fn () => VehicleResource::getUrl('index')],
            'vehicle create' => [fn () => VehicleResource::getUrl('create')],
            'vehicle edit' => [fn () => VehicleResource::getUrl('edit', ['record' => Vehicle::factory()->create()])],
            'categories' => [fn () => VehicleCategoryResource::getUrl('index')],
            'bookings' => [fn () => BookingResource::getUrl('index')],
            'booking create' => [fn () => BookingResource::getUrl('create')],
            'booking view' => [fn () => BookingResource::getUrl('view', ['record' => Booking::factory()->create()])],
            'booking edit' => [fn () => BookingResource::getUrl('edit', ['record' => Booking::factory()->create()])],
            'services' => [fn () => ServiceResource::getUrl('index')],
            'service edit' => [fn () => ServiceResource::getUrl('edit', ['record' => Service::first()])],
            'inbox' => [fn () => MessageResource::getUrl('index')],
            'message view' => [fn () => MessageResource::getUrl('view', ['record' => Message::create(['name' => 'Abebe', 'phone' => '0911000000', 'body' => 'Hello'])])],
            'users' => [fn () => UserResource::getUrl('index')],
            'settings' => [fn () => ManageSettings::getUrl()],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_admin_can_open_every_page(callable $url): void
    {
        $this->actingAs($this->user());

        $this->get($url())->assertOk();
    }

    public function test_staff_cannot_manage_users_or_settings(): void
    {
        $this->actingAs($this->user(UserRole::Staff));

        $this->get(UserResource::getUrl('index'))->assertForbidden();
        $this->get(ManageSettings::getUrl())->assertForbidden();
        $this->get(VehicleResource::getUrl('index'))->assertOk();
    }

    public function test_opening_a_message_marks_it_read(): void
    {
        $this->actingAs($this->user());
        $message = Message::create(['name' => 'Abebe', 'phone' => '0911000000', 'body' => 'Hello']);

        $this->get(MessageResource::getUrl('view', ['record' => $message]))->assertOk();

        $this->assertNotNull($message->fresh()->read_at);
    }
}
