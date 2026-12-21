<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Livewire\BookingForm;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Notifications\CustomerPasswordReset;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class]);
    }

    /** Signed in as a customer while "web" stays the default guard, as on a real request. */
    private function signedIn(?Customer $customer = null): Customer
    {
        $customer ??= Customer::factory()->create();
        $this->actingAs($customer, 'customer');
        Auth::shouldUse('web');

        return $customer;
    }

    public function test_a_visitor_can_register_sign_out_and_sign_in_again(): void
    {
        $this->post('/account/register', [
            'name' => 'Sara Tesfaye', 'phone' => '0911 223 344', 'email' => 'Sara@Example.com',
            'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123',
        ])->assertRedirect('/account');
        $this->assertAuthenticated('customer');
        $this->assertGuest('web');
        $this->get('/account')->assertOk()->assertSee('No upcoming bookings');
        $this->get('/account/profile')->assertOk();

        $this->post('/account/logout')->assertRedirect('/');
        $this->assertGuest('customer');
        $this->get('/account')->assertRedirect('/account/login');

        $this->post('/account/login', ['email' => 'sara@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/account/login', ['email' => 'sara@example.com', 'password' => 'secret-pass-123'])->assertRedirect('/account');
    }

    public function test_the_guest_pages_render(): void
    {
        foreach (['/account/register', '/account/login', '/account/forgot-password', '/account/reset-password/abc'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_customer_can_never_enter_the_admin_panel(): void
    {
        $this->signedIn();

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_customers_see_and_cancel_only_their_own_bookings(): void
    {
        $customer = $this->signedIn();
        $mine = Booking::factory()->create(['customer_id' => $customer->id]);
        $theirs = Booking::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        $this->get('/account')->assertSee($mine->reference)->assertDontSee($theirs->reference);
        $this->post("/account/bookings/{$theirs->reference}/cancel")->assertNotFound();
        $this->post("/account/bookings/{$mine->reference}/cancel")->assertRedirect();

        $this->assertSame(BookingStatus::Cancelled, $mine->refresh()->status);
        $this->assertSame(BookingStatus::Pending, $theirs->refresh()->status);
        $this->assertNull(Activity::query()->where('event', 'status')->firstOrFail()->user_id);
    }

    public function test_an_earlier_booking_needs_the_matching_phone_and_must_be_unclaimed(): void
    {
        $booking = Booking::factory()->create(['customer_phone' => '0911223344']);
        $taken = Booking::factory()->create(['customer_phone' => '0911223344', 'customer_id' => Customer::factory()->create()->id]);
        $customer = $this->signedIn();

        $this->post('/account/bookings', ['reference' => $booking->reference, 'phone' => '0900000000'])->assertSessionHasErrorsIn('claim', 'reference');
        $this->post('/account/bookings', ['reference' => $taken->reference, 'phone' => '0911223344'])->assertSessionHasErrorsIn('claim', 'reference');
        $this->assertNull($booking->refresh()->customer_id);

        $this->post('/account/bookings', ['reference' => $booking->reference, 'phone' => '+251 911 223 344'])->assertSessionHasNoErrors();
        $this->assertSame($customer->id, $booking->refresh()->customer_id);
    }

    public function test_booking_while_signed_in_fills_the_form_and_links_the_booking(): void
    {
        $vehicle = Vehicle::factory()->create();
        $customer = $this->signedIn();
        $form = Livewire::test(BookingForm::class, ['vehicle' => $vehicle])
            ->assertSet('customer_name', $customer->name)
            ->assertSet('customer_phone', $customer->phone);

        $this->travel(10)->seconds();
        $form->call('submit')->assertHasNoErrors();

        $this->assertSame($customer->id, Booking::firstOrFail()->customer_id);
    }

    public function test_the_phone_bar_sends_guests_to_sign_up_and_customers_to_their_bookings(): void
    {
        $this->get('/contact')->assertSee('href="'.route('account.register').'"', false)->assertSee('>Bookings<', false);

        $this->signedIn();
        $this->get('/contact')->assertDontSee('href="'.route('account.register').'"', false);
    }

    public function test_a_changed_password_ends_sessions_opened_before_it(): void
    {
        $customer = Customer::factory()->create();
        $this->post('/account/login', ['email' => $customer->email, 'password' => 'secret-pass-123']);
        $this->get('/account')->assertOk();

        // Changed from somewhere else.
        Customer::findOrFail($customer->id)->update(['password' => 'another-pass-456']);
        Auth::forgetGuards();

        $this->get('/account')->assertRedirect('/account/login');
    }

    private function google(string $email, bool $verified = true): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        Socialite::fake('google', (new SocialiteUser)->map(['id' => 'g-123', 'name' => 'Abebe Kebede', 'email' => $email])
            ->setRaw(['email_verified' => $verified]));
    }

    public function test_the_google_button_shows_only_once_it_is_set_up(): void
    {
        $this->get('/account/login')->assertDontSee('Continue with Google');
        $this->get('/account/google')->assertNotFound();

        $this->google('abebe@example.com');
        $this->get('/account/login')->assertSee('Continue with Google');
        $this->get('/account/register')->assertSee('Continue with Google');
    }

    public function test_google_opens_an_account_then_asks_for_the_phone_number(): void
    {
        $this->google('Abebe@Example.com');

        $this->get('/account/google/callback')->assertRedirect('/account');
        $customer = Customer::where('email', 'abebe@example.com')->firstOrFail();
        $this->assertSame('g-123', $customer->google_id);
        $this->assertNull($customer->password);

        $this->get('/account')->assertRedirect('/account/profile');
        $this->post('/account/profile', ['name' => 'Abebe Kebede', 'phone' => '0911223344', 'email' => 'abebe@example.com'])->assertSessionHasNoErrors();
        $this->get('/account')->assertOk();
    }

    public function test_google_takes_over_an_address_someone_registered_with_a_password(): void
    {
        $existing = Customer::factory()->create(['email' => 'abebe@example.com']);
        $this->google('abebe@example.com');

        $this->get('/account/google/callback')->assertRedirect('/account');

        $existing->refresh();
        $this->assertSame('g-123', $existing->google_id);
        $this->assertNull($existing->password);
        $this->assertAuthenticatedAs($existing, 'customer');
    }

    public function test_google_needs_a_confirmed_email(): void
    {
        $this->google('abebe@example.com', verified: false);

        $this->get('/account/google/callback')->assertRedirect('/account/login')->assertSessionHasErrors('email');
        $this->assertGuest('customer');
        $this->assertSame(0, Customer::count());
    }

    public function test_a_password_can_be_reset_by_email(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();

        $this->post('/account/forgot-password', ['email' => $customer->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($customer, CustomerPasswordReset::class, function (CustomerPasswordReset $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post('/account/reset-password', [
            'token' => $token, 'email' => $customer->email,
            'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect('/account/login');

        $this->post('/account/login', ['email' => $customer->email, 'password' => 'brand-new-pass'])->assertRedirect('/account');
    }
}
