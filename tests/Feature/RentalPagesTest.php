<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MessageType;
use App\Livewire\BookingLookup;
use App\Livewire\CorporateEnquiryForm;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Vehicle;
use App\Support\PhoneNumber;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class RentalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, VehicleCategorySeeder::class, ServiceSeeder::class]);
        RateLimiter::clear('form:corporate:127.0.0.1');
        RateLimiter::clear('booking-lookup:127.0.0.1');
    }

    public function test_rates_page_lists_published_rental_prices(): void
    {
        Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'daily_rate' => 3500, 'weekly_rate' => 3000, 'is_published' => true]);
        Vehicle::factory()->create(['make' => 'Hidden', 'model' => 'Draft', 'is_published' => false]);

        $this->get('/rates')->assertOk()
            ->assertSee('Toyota Corolla')
            ->assertSee('3,500')
            ->assertSee('10 days in a')
            ->assertDontSee('Hidden Draft');
    }

    public function test_corporate_enquiry_reaches_the_inbox(): void
    {
        Notification::fake();

        $form = Livewire::test(CorporateEnquiryForm::class);
        $this->travel(10)->seconds();
        $form
            ->set('company', 'Acme NGO')
            ->set('name', 'Sara Bekele')
            ->set('phone', '0911 234 567')
            ->set('email', 'sara@acme.org')
            ->set('vehicles', '4')
            ->set('types', ['SUV / 4x4', 'Minibus / Van'])
            ->set('duration', '6-12-months')
            ->set('driver', 'yes')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $message = Message::sole();
        $this->assertSame(MessageType::Corporate, $message->type);
        $this->assertSame('Corporate rental: Acme NGO', $message->subject);
        $this->assertStringContainsString('Vehicles needed: 4', $message->body);
        $this->assertStringContainsString('SUV / 4x4, Minibus / Van', $message->body);
        $this->assertStringContainsString('6 to 12 months', $message->body);
    }

    public function test_corporate_enquiry_rejects_unknown_options(): void
    {
        $form = Livewire::test(CorporateEnquiryForm::class);
        $this->travel(10)->seconds();
        $form
            ->set('company', 'Acme')->set('name', 'Sara')->set('phone', '0911234567')->set('email', 'sara@acme.org')
            ->set('types', ['Helicopter'])
            ->set('duration', 'forever')
            ->call('submit')
            ->assertHasErrors(['types.0', 'duration']);

        $this->assertSame(0, Message::count());
    }

    public function test_booking_lookup_needs_reference_and_matching_phone(): void
    {
        $booking = Booking::factory()->create([
            'reference' => 'BT-2612-ABCD',
            'customer_phone' => '0911 23 45 67',
            'status' => BookingStatus::Confirmed,
            'admin_notes' => 'Customer was rude on the phone',
        ]);

        // Wrong phone: generic error, nothing revealed.
        Livewire::test(BookingLookup::class)
            ->set('reference', 'BT-2612-ABCD')->set('phone', '0922 000 000')
            ->call('find')
            ->assertHasErrors('form')
            ->assertSet('bookingId', null)
            ->assertDontSee($booking->customer_name);

        // Same number written differently, lower-case reference: found.
        Livewire::test(BookingLookup::class)
            ->set('reference', 'bt-2612-abcd')->set('phone', '+251911234567')
            ->call('find')
            ->assertHasNoErrors()
            ->assertSet('bookingId', $booking->id)
            ->assertSee('Your booking is confirmed')
            ->assertDontSee('Customer was rude on the phone');
    }

    public function test_booking_lookup_is_rate_limited(): void
    {
        Booking::factory()->create(['reference' => 'BT-2612-WXYZ', 'customer_phone' => '0911234567']);

        $component = Livewire::test(BookingLookup::class);
        for ($i = 0; $i < BookingLookup::MAX_ATTEMPTS; $i++) {
            $component->set('reference', 'BT-0000-'.$i)->set('phone', '0911234567')->call('find');
        }

        // Even the correct pair is refused once the limit is reached.
        $component->set('reference', 'BT-2612-WXYZ')->set('phone', '0911234567')->call('find')
            ->assertSet('bookingId', null)
            ->assertSee('Too many attempts');
    }

    public function test_reference_from_the_email_link_is_prefilled(): void
    {
        $this->get('/my-booking?ref=BT-2612-ABCD')->assertOk()->assertSee('BT-2612-ABCD');
    }

    public function test_phone_numbers_written_differently_match(): void
    {
        $this->assertTrue(PhoneNumber::same('0911 23 45 67', '+251 911 234 567'));
        $this->assertTrue(PhoneNumber::same('251911234567', '0911-234-567'));
        $this->assertFalse(PhoneNumber::same('0911 23 45 67', '0911 23 45 68'));
        $this->assertFalse(PhoneNumber::same('', ''));
    }
}
