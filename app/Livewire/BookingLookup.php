<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Check my booking": the customer enters their booking reference AND the phone number used
 * when booking. Both must match, the error never says which one was wrong, and attempts are
 * rate limited per IP, so references cannot be guessed or used to look up other people.
 * Only booking details are shown, never internal notes.
 */
class BookingLookup extends Component
{
    public const MAX_ATTEMPTS = 6;

    public string $reference = '';

    public string $phone = '';

    #[Locked]
    public ?int $bookingId = null;

    public function mount(): void
    {
        $this->reference = strtoupper(substr((string) request()->query('ref', ''), 0, 20));
    }

    public function find(): void
    {
        $this->validate([
            'reference' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0911 234 567.',
        ], [
            'reference' => 'booking reference',
        ]);

        $key = 'booking-lookup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            $this->addError('form', "Too many attempts. Please try again in {$minutes} minute(s), or call us with your reference.");

            return;
        }

        $reference = strtoupper(preg_replace('/\s+/', '', $this->reference));
        $booking = Booking::query()->where('reference', $reference)->first(['id', 'customer_phone']);

        if (! $booking || ! PhoneNumber::same($booking->customer_phone, $this->phone)) {
            RateLimiter::hit($key, 600);
            $this->bookingId = null;
            $this->addError('form', "We couldn't find a booking with that reference and phone number. Please check both and try again.");

            return;
        }

        RateLimiter::clear($key);
        $this->bookingId = $booking->id;
    }

    public function startOver(): void
    {
        $this->reset(['reference', 'phone', 'bookingId']);
    }

    #[Computed]
    public function booking(): ?Booking
    {
        return $this->bookingId ? Booking::with('vehicle.media', 'vehicle.category')->find($this->bookingId) : null;
    }

    public function render(): View
    {
        return view('livewire.booking-lookup');
    }
}
