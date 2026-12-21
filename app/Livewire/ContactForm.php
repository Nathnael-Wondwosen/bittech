<?php

namespace App\Livewire;

use App\Enums\MessageType;
use App\Livewire\Concerns\WithSpamProtection;
use App\Models\Message;
use App\Models\Service;
use App\Models\Vehicle;
use App\Notifications\MessageReceived;
use App\Support\Notify;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Contact Us / Inquiry form. "Interested in" is a single select encoded as
 * "service:ID", "vehicle:ID" or "general" so the inbox can link to the record.
 */
class ContactForm extends Component
{
    use WithSpamProtection;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $interest = 'general';

    public string $body = '';

    public bool $sent = false;

    public function mount(?string $vehicle = null, ?string $service = null): void
    {
        if ($vehicle && ($v = Vehicle::published()->where('slug', $vehicle)->first())) {
            $this->interest = 'vehicle:'.$v->id;
            $this->body = $v->listing_type->isForRent()
                ? "Hello, I'm interested in renting the {$v->full_name}. "
                : "Hello, I'm interested in buying the {$v->full_name}. ";
        } elseif ($service && ($s = Service::active()->where('slug', $service)->first())) {
            $this->interest = 'service:'.$s->id;
        }
    }

    #[Computed(persist: true, seconds: 600)]
    public function services(): Collection
    {
        return Service::active()->get(['id', 'title', 'icon']);
    }

    #[Computed(persist: true, seconds: 600)]
    public function vehicles(): Collection
    {
        return Vehicle::published()->with('media')->orderBy('make')->orderBy('model')->get(['id', 'make', 'model', 'year']);
    }

    public function submit(): void
    {
        $this->guardAgainstSpam('contact', maxAttempts: 4);

        $allowed = collect(['general'])
            ->merge($this->services->map(fn ($s) => 'service:'.$s->id))
            ->merge($this->vehicles->map(fn ($v) => 'vehicle:'.$v->id))
            ->all();

        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'interest' => ['required', Rule::in($allowed)],
            'body' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0911 234 567.',
            'body.min' => 'Please tell us a little more (at least 10 characters).',
        ], [
            'body' => 'message',
        ]);

        [$kind, $id] = array_pad(explode(':', $data['interest']), 2, null);
        $vehicle = $kind === 'vehicle' ? $this->vehicles->firstWhere('id', (int) $id) : null;
        $service = $kind === 'service' ? $this->services->firstWhere('id', (int) $id) : null;

        $message = Message::create([
            'type' => $vehicle ? MessageType::VehicleInquiry : MessageType::Contact,
            'name' => strip_tags(trim($data['name'])),
            'phone' => PhoneNumber::normalize($data['phone']),
            'email' => $data['email'] ?: null,
            'subject' => $vehicle ? trim("{$vehicle->make} {$vehicle->model} {$vehicle->year}") : ($service?->title ?? 'General inquiry'),
            'vehicle_id' => $vehicle?->id,
            'service_id' => $service?->id,
            'body' => strip_tags($data['body']),
            'ip_address' => request()->ip(),
        ]);

        Notify::office(new MessageReceived($message));

        $this->reset(['name', 'phone', 'email', 'body']);
        $this->interest = 'general';
        $this->sent = true;
    }

    public function sendAnother(): void
    {
        $this->sent = false;
        $this->formStartedAt = now()->getTimestamp();
    }

    public function render(): View
    {
        return view('livewire.contact-form');
    }
}
