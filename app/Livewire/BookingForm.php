<?php

namespace App\Livewire;

use App\Actions\Bookings\CalculateRentalPrice;
use App\Actions\Bookings\CreateBooking;
use App\Exceptions\VehicleUnavailableException;
use App\Livewire\Concerns\WithSpamProtection;
use App\Models\Vehicle;
use App\Notifications\BookingReceived;
use App\Notifications\BookingRequested;
use App\Support\Notify;
use App\Support\PhoneNumber;
use App\Support\RentalQuote;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Two-step booking card on the vehicle page:
 *   Step 1 — dates (+ driver) with live price and availability.
 *   Step 2 — name & phone (email optional) → request sent.
 * Price and availability are always recalculated on the server.
 */
class BookingForm extends Component
{
    use WithSpamProtection;

    #[Locked]
    public int $vehicleId;

    public int $step = 1;

    public string $pickup_date = '';

    public string $return_date = '';

    public bool $with_driver = false;

    public string $customer_name = '';

    public string $customer_phone = '';

    public string $customer_email = '';

    public string $pickup_location = '';

    public string $notes = '';

    public function mount(Vehicle $vehicle, ?string $from = null, ?string $to = null): void
    {
        $this->vehicleId = $vehicle->id;

        if ($customer = auth('customer')->user()) {
            $this->customer_name = $customer->name;
            $this->customer_phone = $customer->phone;
            $this->customer_email = $customer->email;
        }
        $this->with_driver = (bool) $vehicle->driver_required;

        $from = $this->safeDate($from);
        $to = $this->safeDate($to);

        if ($from && $to && $from->gte(today()) && $to->gte($from)) {
            $this->pickup_date = $from->toDateString();
            $this->return_date = $to->toDateString();
        } else {
            $this->pickup_date = today()->addDay()->toDateString();
            $this->return_date = today()->addDays(4)->toDateString();
        }
    }

    #[Computed]
    public function vehicle(): Vehicle
    {
        return Vehicle::findOrFail($this->vehicleId);
    }

    #[Computed]
    public function quote(): ?RentalQuote
    {
        $from = $this->safeDate($this->pickup_date);
        $to = $this->safeDate($this->return_date);

        if (! $from || ! $to || $from->lt(today()) || $to->lt($from)) {
            return null;
        }

        try {
            return app(CalculateRentalPrice::class)($this->vehicle, $from, $to, $this->with_driver);
        } catch (Throwable) {
            return null;
        }
    }

    #[Computed]
    public function available(): ?bool
    {
        $quote = $this->quote;

        return $quote ? $this->vehicle->isAvailableBetween($quote->pickupDate, $quote->returnDate) : null;
    }

    public function updatedPickupDate(): void
    {
        // Keep the return date valid when the pickup date moves past it.
        $from = $this->safeDate($this->pickup_date);
        $to = $this->safeDate($this->return_date);
        if ($from && (! $to || $to->lt($from))) {
            $this->return_date = $from->addDays(1)->toDateString();
        }
        $this->resetErrorBag(['pickup_date', 'return_date']);
    }

    public function updatedReturnDate(): void
    {
        $this->resetErrorBag(['pickup_date', 'return_date']);
    }

    public function continue(): void
    {
        $this->validate($this->dateRules(), [], $this->attributes());

        if ($this->available === false) {
            $this->addError('return_date', 'This vehicle is already booked for some of these days. Please choose other dates.');

            return;
        }

        $this->step = 2;
        $this->dispatch('booking-step-changed');
    }

    public function back(): void
    {
        $this->step = 1;
    }

    public function submit(): void
    {
        $this->guardAgainstSpam('booking', maxAttempts: 5);

        $data = $this->validate([
            ...$this->dateRules(),
            'with_driver' => ['boolean'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
            'customer_email' => ['nullable', 'email:rfc', 'max:150'],
            'pickup_location' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_phone.regex' => 'Please enter a valid phone number, e.g. 0911 234 567.',
        ], $this->attributes());

        $data['customer_name'] = strip_tags(trim($data['customer_name']));
        $data['customer_phone'] = PhoneNumber::normalize($data['customer_phone']);
        $data['customer_email'] = $data['customer_email'] ?: null;
        $data['pickup_location'] = $data['pickup_location'] ? strip_tags($data['pickup_location']) : null;
        $data['notes'] = $data['notes'] ? strip_tags($data['notes']) : null;

        // Taken from the session, never from the form.
        $data['customer_id'] = auth('customer')->id();

        try {
            $booking = app(CreateBooking::class)($this->vehicle, $data, request()->ip());
        } catch (VehicleUnavailableException $e) {
            $this->step = 1;
            $this->addError('return_date', $e->getMessage());

            return;
        } catch (InvalidArgumentException $e) {
            $this->step = 1;
            $this->addError('return_date', $e->getMessage());

            return;
        }

        $booking->setRelation('vehicle', $this->vehicle);
        Notify::office(new BookingRequested($booking));
        Notify::customer($booking, new BookingReceived($booking));

        $this->redirect(URL::temporarySignedRoute('booking.confirmed', now()->addDays(7), ['booking' => $booking]), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.booking-form');
    }

    /* ------------------------------------------------------------------ helpers */

    private function dateRules(): array
    {
        return [
            'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addYear()->toDateString()],
            'return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:pickup_date', 'before:'.today()->addYears(2)->toDateString()],
        ];
    }

    private function attributes(): array
    {
        return [
            'pickup_date' => 'pickup date',
            'return_date' => 'return date',
            'customer_name' => 'full name',
            'customer_phone' => 'phone number',
            'customer_email' => 'email',
        ];
    }

    private function safeDate(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }
    }
}
