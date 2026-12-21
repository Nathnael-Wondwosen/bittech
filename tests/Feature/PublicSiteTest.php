<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MessageType;
use App\Livewire\BookingForm;
use App\Livewire\ContactForm;
use App\Livewire\VehicleBrowser;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class, ServiceSeeder::class]);
        RateLimiter::clear('form:booking:127.0.0.1');
        RateLimiter::clear('form:contact:127.0.0.1');
    }

    public function test_public_pages_render(): void
    {
        $vehicle = Vehicle::factory()->create();

        foreach (['/', '/about', '/rates', '/how-to-rent', '/corporate-rental', '/chauffeur-airport-transfer', '/my-booking', '/vehicles', '/vehicles?listing=sale', '/services', '/contact', '/terms', '/privacy', '/sitemap.xml', '/vehicles/'.$vehicle->slug] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_legal_pages_show_admin_text_sanitised(): void
    {
        \App\Models\Setting::put('terms', '<h2>Deposit</h2><p>5,000 ETB</p><script>alert(1)</script>');

        $this->get('/terms')->assertOk()->assertSee('5,000 ETB')->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/privacy')->assertOk()->assertSee('What we collect');
    }

    public function test_testimonials_show_only_when_added_in_admin(): void
    {
        $this->get('/')->assertOk()->assertDontSee('What Our Customers Say');

        \App\Models\Setting::put('testimonials', [['name' => 'Hana T.', 'origin' => 'Addis Ababa', 'rating' => 5, 'quote' => 'Clean car and quick confirmation.']]);

        $this->get('/')->assertSee('What Our Customers Say')->assertSee('Clean car and quick confirmation.');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_unpublished_vehicle_is_not_found(): void
    {
        $vehicle = Vehicle::factory()->create(['is_published' => false]);

        $this->get('/vehicles/'.$vehicle->slug)->assertNotFound();
    }

    public function test_customer_can_book_in_two_steps(): void
    {
        Notification::fake();
        $vehicle = Vehicle::factory()->create(['daily_rate' => 3000]);

        $component = Livewire::test(BookingForm::class, ['vehicle' => $vehicle])
            ->set('pickup_date', today()->addDays(2)->toDateString())
            ->set('return_date', today()->addDays(5)->toDateString())
            ->call('continue')
            ->assertSet('step', 2);

        $this->travel(5)->seconds();

        $component
            ->set('customer_name', 'Abebe Kebede')
            ->set('customer_phone', '0911 234 567')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('9000.00', $booking->total);
        $this->assertSame(3, $booking->days);
    }

    public function test_booking_form_blocks_taken_dates(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create([
            'pickup_date' => today()->addDays(3),
            'return_date' => today()->addDays(6),
        ]);

        Livewire::test(BookingForm::class, ['vehicle' => $vehicle])
            ->set('pickup_date', today()->addDays(5)->toDateString())
            ->set('return_date', today()->addDays(8)->toDateString())
            ->call('continue')
            ->assertHasErrors('return_date')
            ->assertSet('step', 1);
    }

    public function test_booking_rejects_past_dates_and_bad_phone(): void
    {
        $vehicle = Vehicle::factory()->create();

        Livewire::test(BookingForm::class, ['vehicle' => $vehicle])
            ->set('pickup_date', today()->subDay()->toDateString())
            ->call('continue')
            ->assertHasErrors('pickup_date');

        $component = Livewire::test(BookingForm::class, ['vehicle' => $vehicle])->call('continue');
        $this->travel(5)->seconds();
        $component->set('customer_name', 'Abebe')->set('customer_phone', 'not a phone')->call('submit')
            ->assertHasErrors('customer_phone');

        $this->assertSame(0, Booking::count());
    }

    public function test_honeypot_and_too_fast_submissions_are_rejected(): void
    {
        $vehicle = Vehicle::factory()->create();

        // Submitted instantly (no travel) → rejected as a bot.
        Livewire::test(BookingForm::class, ['vehicle' => $vehicle])
            ->call('continue')
            ->set('customer_name', 'Bot')->set('customer_phone', '0911234567')
            ->call('submit')
            ->assertHasErrors('form');

        // Honeypot filled → rejected.
        $component = Livewire::test(BookingForm::class, ['vehicle' => $vehicle])->call('continue');
        $this->travel(5)->seconds();
        $component->set('website', 'http://spam.test')
            ->set('customer_name', 'Bot')->set('customer_phone', '0911234567')
            ->call('submit')
            ->assertHasErrors('form');

        $this->assertSame(0, Booking::count());
    }

    public function test_booking_confirmation_requires_signed_link(): void
    {
        $booking = Booking::factory()->create();

        $this->get('/booking/'.$booking->reference.'/confirmed')->assertForbidden();
    }

    public function test_contact_form_creates_message_and_notifies_office(): void
    {
        Notification::fake();
        $vehicle = Vehicle::factory()->create();

        $component = Livewire::test(ContactForm::class, ['vehicle' => $vehicle->slug])
            ->assertSet('interest', 'vehicle:'.$vehicle->id);

        $this->travel(5)->seconds();

        $component
            ->set('name', 'Hana Tesfaye')
            ->set('phone', '+251 911 234 567')
            ->set('body', 'Is this vehicle available next week?')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $message = Message::sole();
        $this->assertSame(MessageType::VehicleInquiry, $message->type);
        $this->assertSame($vehicle->id, $message->vehicle_id);
        $this->assertNull($message->read_at);
    }

    public function test_contact_form_rejects_tampered_interest(): void
    {
        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();

        $component->set('name', 'X Y')->set('phone', '0911234567')->set('body', 'Hello there, testing.')
            ->set('interest', 'vehicle:999999')
            ->call('submit')
            ->assertHasErrors('interest');
    }

    public function test_vehicle_browser_filters_by_dates_and_category(): void
    {
        $suv = VehicleCategory::where('slug', 'suv')->value('id');
        $free = Vehicle::factory()->create(['vehicle_category_id' => $suv]);
        $taken = Vehicle::factory()->create(['vehicle_category_id' => $suv]);
        Booking::factory()->for($taken)->create(['pickup_date' => today()->addDays(10), 'return_date' => today()->addDays(12)]);

        Livewire::test(VehicleBrowser::class)
            ->set('from', today()->addDays(11)->toDateString())
            ->set('to', today()->addDays(13)->toDateString())
            ->assertSee($free->model)
            ->assertDontSee($taken->model);

        Livewire::test(VehicleBrowser::class)
            ->set('category', 'commercial')
            ->assertDontSee($free->model);
    }

    public function test_vehicle_browser_repairs_a_return_date_before_the_pickup(): void
    {
        $pickup = today()->addDays(10)->toImmutable();

        foreach ([today()->addDays(5)->toDateString(), ''] as $badReturn) {
            Livewire::withQueryParams(['from' => $pickup->toDateString(), 'to' => $badReturn])
                ->test(VehicleBrowser::class)
                ->assertSet('from', $pickup->toDateString())
                ->assertSet('to', $pickup->addDays(VehicleBrowser::DEFAULT_TRIP_DAYS)->toDateString());
        }

        // A valid pair is left alone, including a same-day return.
        foreach ([0, 2] as $days) {
            Livewire::withQueryParams(['from' => $pickup->toDateString(), 'to' => $pickup->addDays($days)->toDateString()])
                ->test(VehicleBrowser::class)
                ->assertSet('to', $pickup->addDays($days)->toDateString());
        }
    }

    public function test_service_rich_text_is_sanitised(): void
    {
        Service::first()->update(['description' => '<p>Safe</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>']);

        $this->get('/services')
            ->assertOk()
            ->assertSee('Safe')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_home_page_presents_every_business_sector(): void
    {
        $response = $this->get('/')->assertOk()->assertSee('Government Institutions')->assertSee('Discovery &amp; Analysis', false);

        foreach (Service::active()->get() as $service) {
            $response->assertSee(route('services.show', $service), false);
        }
    }

    public function test_each_sector_has_its_own_page_with_an_enquiry_form(): void
    {
        $service = Service::where('slug', 'industry-plant')->firstOrFail();

        $this->get('/services/industry-plant')->assertOk()
            ->assertSee('Automation &amp; workflow optimization', false)
            ->assertSee('Our services in detail')
            ->assertSee('Machinery procurement')
            ->assertSee('Common questions')
            ->assertSeeLivewire(ContactForm::class);
        $this->get('/photo-credits')->assertOk()->assertSee('CC BY');
        $this->get('/sitemap.xml')->assertSee(route('services.show', $service), false);

        Livewire::test(ContactForm::class, ['service' => $service->slug])->assertSet('interest', 'service:'.$service->id);

        $service->update(['is_active' => false]);
        $this->get('/services/industry-plant')->assertNotFound();
    }
}
