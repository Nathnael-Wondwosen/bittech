<?php

namespace Tests\Feature;

use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingStatusChanged;
use App\Notifications\Channels\SmsChannel;
use App\Support\PhoneNumber;
use App\Support\Sms\SmsGateway;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        $this->withoutDefer();
    }

    private function booking(?string $email = 'hana@example.com'): Booking
    {
        return Booking::factory()->create([
            'customer_phone' => '0911 23 45 67',
            'customer_email' => $email,
            'status' => BookingStatus::Pending,
        ]);
    }

    public function test_confirming_notifies_customer_by_email_and_sms(): void
    {
        Notification::fake();
        $booking = $this->booking();

        app(TransitionBooking::class)($booking, BookingStatus::Confirmed);

        Notification::assertSentOnDemand(BookingStatusChanged::class, function ($n, array $channels, AnonymousNotifiable $to) {
            return $channels === ['mail', SmsChannel::class]
                && $to->routes['mail'] === 'hana@example.com'
                && $to->routes['sms'] === '+251911234567';
        });
    }

    public function test_customer_without_email_gets_sms_only(): void
    {
        Notification::fake();
        $booking = $this->booking(email: null);

        app(TransitionBooking::class)($booking, BookingStatus::Cancelled, 'internal reason');

        Notification::assertSentOnDemand(BookingStatusChanged::class,
            fn ($n, array $channels) => $channels === [SmsChannel::class]);
    }

    public function test_hand_over_and_return_do_not_notify(): void
    {
        Notification::fake();
        $booking = $this->booking();
        $booking->forceFill(['status' => BookingStatus::Confirmed])->save();

        app(TransitionBooking::class)($booking, BookingStatus::Active);
        app(TransitionBooking::class)($booking, BookingStatus::Completed);

        Notification::assertNothingSent();
    }

    public function test_sms_text_is_sent_through_the_gateway_without_internal_notes(): void
    {
        $gateway = new class implements SmsGateway
        {
            public array $sent = [];

            public function send(string $to, string $message): void
            {
                $this->sent[] = compact('to', 'message');
            }
        };
        $this->app->instance(SmsGateway::class, $gateway);

        $booking = $this->booking(email: null);
        app(TransitionBooking::class)($booking, BookingStatus::Cancelled, 'customer was rude');

        $this->assertCount(1, $gateway->sent);
        $this->assertSame('+251911234567', $gateway->sent[0]['to']);
        $this->assertStringContainsString($booking->reference, $gateway->sent[0]['message']);
        $this->assertStringNotContainsString('rude', $gateway->sent[0]['message']);
    }

    public function test_confirmation_email_renders(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['status' => BookingStatus::Confirmed])->save();

        $html = (string) (new BookingStatusChanged($booking))->toMail(new AnonymousNotifiable)->render();

        $this->assertStringContainsString($booking->reference, $html);
        $this->assertStringContainsString('confirmed', $html);
    }

    public static function phones(): array
    {
        return [
            ['0911 23 45 67', '+251911234567'],
            ['+251 911-234-567', '+251911234567'],
            ['251911234567', '+251911234567'],
            ['911234567', '+251911234567'],
            ['0711234567', '+251711234567'],
            ['00447700900123', '+447700900123'],
            ['12345', null],
            ['', null],
        ];
    }

    #[DataProvider('phones')]
    public function test_phone_numbers_are_converted_for_sms(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::toE164($input));
    }
}
