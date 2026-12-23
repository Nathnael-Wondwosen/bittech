@php
    use App\Enums\BookingStatus;
    $fmt = fn ($n) => \Illuminate\Support\Number::format((float) $n);
@endphp

<div>
    @if ($b = $this->booking)
        @php
            $v = $b->vehicle;
            $media = $v?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
            $steps = [
                BookingStatus::Pending->value => 'Request received',
                BookingStatus::Confirmed->value => 'Confirmed',
                BookingStatus::Active->value => 'On rent',
                BookingStatus::Completed->value => 'Completed',
            ];
            $order = array_keys($steps);
            $current = array_search($b->status->value, $order, true);
            $message = match ($b->status) {
                BookingStatus::Pending => ['Your request is with our team', 'We will call or SMS you shortly to confirm the details and explain payment.', 'amber'],
                BookingStatus::Confirmed => ['Your booking is confirmed', 'Please bring your ID or passport and driving licence when you pick up the vehicle.', 'sky'],
                BookingStatus::Active => ['Enjoy your trip', 'The vehicle is currently with you. Call us any time if you need help on the road.', 'brand'],
                BookingStatus::Completed => ['Thank you for renting with us', 'This rental is complete. We hope to see you again soon.', 'emerald'],
                BookingStatus::Cancelled => ['This booking was cancelled', 'If this is unexpected, or you would like to book again, please contact us.', 'red'],
            };
            $wa = whatsapp_url("Hello BitTech, I have a question about my booking {$b->reference}.");
            $phone = setting('phone');
        @endphp

        <div class="card overflow-hidden" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
            <div class="flex flex-col items-start justify-between gap-3 bg-navy-900 px-6 py-5 text-white sm:flex-row sm:items-center sm:px-8">
                <div>
                    <p class="text-xs font-semibold tracking-[0.2em] text-white/60 uppercase">Booking reference</p>
                    <p class="mt-1 font-mono text-2xl font-extrabold tracking-wider">{{ $b->reference }}</p>
                </div>
                <span @class([
                    'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-bold ring-1',
                    'bg-amber-400/15 text-amber-200 ring-amber-300/30' => $message[2] === 'amber',
                    'bg-sky-400/15 text-sky-200 ring-sky-300/30' => $message[2] === 'sky',
                    'bg-brand-500/20 text-brand-100 ring-brand-300/30' => $message[2] === 'brand',
                    'bg-emerald-400/15 text-emerald-200 ring-emerald-300/30' => $message[2] === 'emerald',
                    'bg-red-400/15 text-red-200 ring-red-300/30' => $message[2] === 'red',
                ])>
                    <span class="size-2 rounded-full bg-current"></span>{{ $b->status->getLabel() }}
                </span>
            </div>

            {{-- Progress --}}
            @if ($b->status !== BookingStatus::Cancelled)
                <ol class="grid grid-cols-4 gap-2 border-b border-navy-100 px-6 py-6 sm:px-8">
                    @foreach ($steps as $value => $label)
                        @php($done = $loop->index <= $current)
                        <li class="relative text-center">
                            @unless ($loop->last)
                                <span @class(['absolute top-4 left-1/2 h-0.5 w-full', 'bg-brand-500' => $loop->index < $current, 'bg-navy-100' => $loop->index >= $current]) aria-hidden="true"></span>
                            @endunless
                            <span @class([
                                'relative mx-auto flex size-8 items-center justify-center rounded-full text-xs font-extrabold ring-4 ring-white',
                                'bg-brand-600 text-white' => $done,
                                'bg-navy-50 text-navy-300' => ! $done,
                            ])>
                                @if ($done) <x-heroicon-m-check class="size-4" /> @else {{ $loop->iteration }} @endif
                            </span>
                            <span @class(['mt-2 block text-[11px] font-semibold sm:text-xs', 'text-navy-900' => $done, 'text-ink-400' => ! $done])>{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="px-6 pt-6 sm:px-8">
                <p class="text-lg font-extrabold text-navy-900">{{ $message[0] }}</p>
                <p class="mt-1 text-sm text-ink-600">{{ $message[1] }}</p>
            </div>

            <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-[180px_1fr] sm:p-8">
                <div class="overflow-hidden rounded-2xl bg-gradient-to-br from-white to-navy-50">
                    @if ($media)
                        <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('thumb') }}" width="480" height="320" alt="{{ $v->full_name }}" class="aspect-[3/2] w-full object-cover">
                    @else
                        <div class="flex aspect-[3/2] items-center justify-center p-4"><x-vehicle-illustration :category="$v?->category" /></div>
                    @endif
                </div>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div class="col-span-2">
                        <dt class="text-ink-500">Vehicle</dt>
                        <dd class="text-lg font-bold text-ink-950">{{ $v?->full_name ?? 'Vehicle' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">Pickup</dt>
                        <dd class="font-semibold text-ink-900">{{ $b->pickup_date->format('D, M j, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">Return</dt>
                        <dd class="font-semibold text-ink-900">{{ $b->return_date->format('D, M j, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">Duration</dt>
                        <dd class="font-semibold text-ink-900">{{ $b->days }} {{ str('day')->plural($b->days) }}{{ $b->with_driver ? ' · with driver' : '' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">{{ $b->status === BookingStatus::Pending ? 'Estimated total' : 'Total' }}</dt>
                        <dd class="text-lg font-extrabold text-ink-950">{{ $fmt($b->total) }} ETB</dd>
                    </div>
                    @if ($b->pickup_location)
                        <div class="col-span-2">
                            <dt class="text-ink-500">Pickup location</dt>
                            <dd class="font-semibold text-ink-900">{{ $b->pickup_location }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ((float) $b->deposit_amount > 0 && in_array($b->status, [BookingStatus::Pending, BookingStatus::Confirmed], true))
                <p class="border-t border-ink-100 px-6 py-4 text-sm text-ink-500 sm:px-8">
                    A refundable security deposit of <span class="font-semibold text-ink-800">{{ $fmt($b->deposit_amount) }} ETB</span> applies.
                </p>
            @endif

            <div class="flex flex-wrap items-center gap-3 border-t border-ink-100 bg-navy-50/50 px-6 py-5 sm:px-8">
                <p class="mr-auto text-sm text-ink-600">Need to change something? Contact us with your reference.</p>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-outline btn-sm"><x-heroicon-o-phone class="size-4" /> Call</a>
                @endif
                @if ($wa)
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm">WhatsApp</a>
                @endif
            </div>
        </div>

        <button type="button" wire:click="startOver" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:text-brand-600">
            <x-heroicon-m-arrow-left class="size-4" /> Check another booking
        </button>
    @else
        <div class="card p-6 sm:p-8">
            <h2 class="text-2xl font-extrabold text-ink-950">Find your booking</h2>
            <p class="mt-1 text-sm text-ink-500">Enter the reference from your confirmation (e.g. BT-2612-ABCD) and the phone number you booked with.</p>

            <form wire:submit="find" class="mt-8 grid gap-5" novalidate>
                <div>
                    <label for="l-ref" class="label">Booking reference</label>
                    <input id="l-ref" type="text" wire:model.blur="reference" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="BT-0000-XXXX"
                           @class(['input font-mono tracking-wider uppercase', 'input-error' => $errors->has('reference')])>
                    @error('reference') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="l-phone" class="label">Phone number used for the booking</label>
                    <input id="l-phone" type="tel" inputmode="tel" wire:model.blur="phone" autocomplete="tel" placeholder="09XX XXX XXX"
                           @class(['input', 'input-error' => $errors->has('phone')])>
                    @error('phone') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>

                @error('form')
                    <p class="flex gap-2 rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700"><x-heroicon-m-exclamation-circle class="mt-0.5 size-4 shrink-0" />{{ $message }}</p>
                @enderror

                <button type="submit" class="btn btn-primary btn-lg w-full" wire:loading.attr="disabled" wire:target="find">
                    <svg wire:loading wire:target="find" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span wire:loading.remove wire:target="find">Check status</span>
                    <span wire:loading wire:target="find">Checking…</span>
                </button>
            </form>
        </div>
    @endif
</div>
