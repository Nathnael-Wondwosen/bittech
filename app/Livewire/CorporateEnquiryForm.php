<?php

namespace App\Livewire;

use App\Enums\MessageType;
use App\Livewire\Concerns\WithSpamProtection;
use App\Models\Message;
use App\Notifications\MessageReceived;
use App\Support\Notify;
use App\Support\PhoneNumber;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Corporate & long-term rental enquiry. Saved to the admin inbox as a "Corporate Enquiry"
 * with the answers laid out line by line, and the office is notified like any other message.
 */
class CorporateEnquiryForm extends Component
{
    use WithSpamProtection;

    public const DURATIONS = [
        'under-1-month' => 'Less than a month',
        '1-3-months' => '1 to 3 months',
        '3-6-months' => '3 to 6 months',
        '6-12-months' => '6 to 12 months',
        'over-12-months' => 'More than a year',
        'recurring' => 'Recurring / as needed',
    ];

    public const VEHICLE_TYPES = ['SUV / 4x4', 'Sedan', 'Pickup', 'Minibus / Van', 'Bus'];

    public string $company = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $vehicles = '1';

    /** @var list<string> */
    public array $types = [];

    public string $duration = '1-3-months';

    public string $driver = 'either';

    public string $start = '';

    public string $details = '';

    public bool $sent = false;

    public function submit(): void
    {
        $this->guardAgainstSpam('corporate', maxAttempts: 3);

        $data = $this->validate([
            'company' => ['required', 'string', 'min:2', 'max:150'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
            'email' => ['required', 'email:rfc', 'max:150'],
            'vehicles' => ['required', 'integer', 'min:1', 'max:200'],
            'types' => ['array', 'max:5'],
            'types.*' => [Rule::in(self::VEHICLE_TYPES)],
            'duration' => ['required', Rule::in(array_keys(self::DURATIONS))],
            'driver' => ['required', Rule::in(['yes', 'no', 'either'])],
            'start' => ['nullable', 'date', 'after_or_equal:today'],
            'details' => ['nullable', 'string', 'max:3000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0911 234 567.',
            'start.after_or_equal' => 'Please choose today or a later date.',
        ], [
            'vehicles' => 'number of vehicles',
            'start' => 'start date',
        ]);

        $company = strip_tags(trim($data['company']));
        $lines = [
            'Company / organisation: '.$company,
            'Vehicles needed: '.(int) $data['vehicles'],
            'Vehicle types: '.($data['types'] ? implode(', ', $data['types']) : 'Not specified'),
            'Duration: '.self::DURATIONS[$data['duration']],
            'With driver: '.['yes' => 'Yes', 'no' => 'No, self-drive', 'either' => 'Either / not sure'][$data['driver']],
            'Start date: '.($data['start'] ? date('j M Y', strtotime($data['start'])) : 'Not specified'),
        ];
        if (filled($data['details'])) {
            $lines[] = '';
            $lines[] = strip_tags($data['details']);
        }

        $message = Message::create([
            'type' => MessageType::Corporate,
            'name' => strip_tags(trim($data['name'])),
            'phone' => PhoneNumber::normalize($data['phone']),
            'email' => $data['email'],
            'subject' => 'Corporate rental: '.str($company)->limit(100),
            'body' => implode("\n", $lines),
            'ip_address' => request()->ip(),
        ]);

        Notify::office(new MessageReceived($message));

        $this->reset(['company', 'name', 'phone', 'email', 'types', 'start', 'details']);
        $this->vehicles = '1';
        $this->duration = '1-3-months';
        $this->driver = 'either';
        $this->sent = true;
    }

    public function sendAnother(): void
    {
        $this->sent = false;
        $this->formStartedAt = now()->getTimestamp();
    }

    public function render(): View
    {
        return view('livewire.corporate-enquiry-form');
    }
}
