@php
    $vehicle = $this->vehicle;
    $quote = $this->quote;
    $available = $this->available;
    $fmt = fn ($n) => \Illuminate\Support\Number::format((float) $n);
@endphp

<div id="book" class="card overflow-hidden" x-data @booking-step-changed.window="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
    {{-- Header --}}
    <div class="relative overflow-hidden bg-navy-800 px-6 py-5 text-white">
        <div class="pointer-events-none absolute -top-16 -right-10 size-40 rounded-full bg-brand-600/40 blur-2xl"></div>
        <p class="relative text-xs font-semibold tracking-wider text-ink-300 uppercase">Daily rate</p>
        <p class="relative mt-1 text-3xl font-extrabold">
            {{ $fmt($vehicle->daily_rate) }} <span class="text-base font-semibold text-ink-300">ETB / day</span>
        </p>
        @if ($vehicle->weekly_rate || $vehicle->monthly_rate)
            <div class="relative mt-3 flex flex-wrap gap-2 text-xs">
                @if ($vehicle->weekly_rate)
                    <span class="chip bg-white/10 text-ink-100 ring-1 ring-white/10">7+ days: {{ $fmt($vehicle->weekly_rate) }}/day</span>
                @endif
                @if ($vehicle->monthly_rate)
                    <span class="chip bg-white/10 text-ink-100 ring-1 ring-white/10">30+ days: {{ $fmt($vehicle->monthly_rate) }}/day</span>
                @endif
            </div>
        @endif
    </div>

    {{-- Steps --}}
    <ol class="flex items-center gap-3 border-b border-ink-100 px-6 py-3.5 text-xs font-semibold" aria-label="Booking steps">
        @foreach ([1 => 'Dates & price', 2 => 'Your details'] as $n => $label)
            <li class="flex items-center gap-2 {{ $step >= $n ? 'text-ink-900' : 'text-ink-400' }}">
                <span @class([
                    'flex size-6 items-center justify-center rounded-full text-[11px] transition',
                    'bg-brand-600 text-white' => $step === $n,
                    'bg-emerald-500 text-white' => $step > $n,
                    'bg-ink-100 text-ink-500' => $step < $n,
                ])>
                    @if ($step > $n) <x-heroicon-m-check class="size-3.5" /> @else {{ $n }} @endif
                </span>
                {{ $label }}
            </li>
            @if ($n === 1) <li class="h-px flex-1 bg-ink-200" aria-hidden="true"></li> @endif
        @endforeach
    </ol>

    <div class="p-6">
        @if ($step === 1)
            <div class="space-y-5" wire:key="step-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pickup_date" class="label">Pickup</label>
                        {{-- Moves a return date that is now too early right away. Left to the server alone, its answer would
                             overwrite a return date chosen in the meantime on a slow connection. --}}
                        <input id="pickup_date" type="date" wire:model.live="pickup_date"
                               x-on:input.capture="const v = $event.target.value; if (v.length === 10 && $wire.return_date < v) $wire.return_date = new Date(Date.parse(v + 'T00:00:00Z') + 864e5).toISOString().slice(0, 10)" min="{{ today()->toDateString() }}"
                               @class(['input px-3', 'input-error' => $errors->has('pickup_date')])>
                    </div>
                    <div>
                        <label for="return_date" class="label">Return</label>
                        <input id="return_date" type="date" wire:model.live="return_date" min="{{ $pickup_date ?: today()->toDateString() }}"
                               @class(['input px-3', 'input-error' => $errors->has('return_date')])>
                    </div>
                </div>
                @error('pickup_date') <p class="field-error -mt-3"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                @error('return_date') <p class="field-error -mt-3"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror

                {{-- Driver --}}
                @if ($vehicle->driver_required)
                    <div class="flex items-center gap-3 rounded-2xl bg-brand-50 p-4 text-sm text-brand-900">
                        <x-heroicon-o-user-circle class="size-6 shrink-0 text-brand-600" />
                        <p><span class="font-bold">Professional driver included</span> with this vehicle ({{ $fmt($vehicle->driver_daily_rate) }} ETB/day).</p>
                    </div>
                @elseif ($vehicle->driver_daily_rate)
                    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl p-4 ring-1 ring-ink-200 transition hover:ring-ink-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-brand-300">
                        <span class="flex items-center gap-3">
                            <x-heroicon-o-user-circle class="size-6 shrink-0 text-brand-600" />
                            <span>
                                <span class="block text-sm font-bold text-ink-900">Add a driver</span>
                                <span class="block text-xs text-ink-500">+{{ $fmt($vehicle->driver_daily_rate) }} ETB per day</span>
                            </span>
                        </span>
                        <span class="relative inline-flex">
                            <input type="checkbox" wire:model.live="with_driver" class="peer sr-only">
                            <span class="h-6 w-11 rounded-full bg-ink-200 transition peer-checked:bg-brand-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500"></span>
                            <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                @endif

                {{-- Price breakdown --}}
                <div class="rounded-2xl bg-ink-50 p-4 transition-opacity" wire:loading.class="opacity-50" wire:target="pickup_date,return_date,with_driver">
                    @if ($quote)
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex justify-between gap-4 text-ink-600">
                                <dt>{{ $quote->days }} {{ str('day')->plural($quote->days) }} × {{ $fmt($quote->dailyRate) }} ETB</dt>
                                <dd class="font-semibold text-ink-900">{{ $fmt($quote->rentalTotal) }} ETB</dd>
                            </div>
                            @if ($quote->driverTotal > 0)
                                <div class="flex justify-between gap-4 text-ink-600">
                                    <dt>Driver · {{ $quote->days }} {{ str('day')->plural($quote->days) }}</dt>
                                    <dd class="font-semibold text-ink-900">{{ $fmt($quote->driverTotal) }} ETB</dd>
                                </div>
                            @endif
                            @if ($quote->savings() > 0)
                                <div class="flex justify-between gap-4 text-emerald-700">
                                    <dt>{{ ucfirst($quote->rateTier) }} rate saving</dt>
                                    <dd class="font-semibold">−{{ $fmt($quote->savings()) }} ETB</dd>
                                </div>
                            @endif
                            <div class="flex items-baseline justify-between gap-4 border-t border-ink-200 pt-3">
                                <dt class="font-bold text-ink-900">Total</dt>
                                <dd class="text-2xl font-extrabold text-ink-950">{{ $fmt($quote->total) }} <span class="text-sm font-semibold text-ink-500">ETB</span></dd>
                            </div>
                            @if ($quote->depositAmount > 0)
                                <p class="text-xs text-ink-500">+ {{ $fmt($quote->depositAmount) }} ETB refundable security deposit.</p>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-ink-500">Choose your pickup and return dates to see the total price.</p>
                    @endif
                </div>

                @if ($available === true)
                    <p class="flex items-center gap-2 text-sm font-semibold text-emerald-700">
                        <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span></span>
                        Available for your dates
                    </p>
                @elseif ($available === false)
                    <p class="flex items-center gap-2 text-sm font-semibold text-red-600">
                        <x-heroicon-m-x-circle class="size-5" /> Already booked on some of these days
                    </p>
                @endif

                <button type="button" wire:click="continue" class="btn btn-primary btn-lg w-full" @disabled($available === false)>
                    <span wire:loading.remove wire:target="continue">Continue</span>
                    <span wire:loading wire:target="continue">Checking…</span>
                    <x-heroicon-m-arrow-right class="size-5" wire:loading.remove wire:target="continue" />
                </button>
            </div>
        @else
            <form wire:submit="submit" class="space-y-4" wire:key="step-2" novalidate>
                {{-- Summary --}}
                <div class="flex items-center justify-between gap-3 rounded-2xl bg-ink-50 p-4 text-sm">
                    <div>
                        <p class="font-bold text-ink-900">
                            {{ \Carbon\Carbon::parse($pickup_date)->format('M j') }} → {{ \Carbon\Carbon::parse($return_date)->format('M j, Y') }}
                        </p>
                        <p class="text-ink-500">{{ $quote?->days }} {{ str('day')->plural($quote?->days ?? 1) }}{{ $quote?->withDriver ? ' · with driver' : '' }} · <span class="font-semibold text-ink-800">{{ $fmt($quote?->total) }} ETB</span></p>
                    </div>
                    <button type="button" wire:click="back" class="btn btn-ghost btn-sm text-brand-700">Change</button>
                </div>

                @guest('customer')
                    <p class="rounded-xl bg-navy-50 p-3 text-xs text-ink-600">
                        <a href="{{ route('account.login') }}" class="font-bold text-brand-700">Sign in</a> or
                        <a href="{{ route('account.register') }}" class="font-bold text-brand-700">create an account</a> to follow your booking. You can also book without one.
                    </p>
                @endguest
                <div>
                    <label for="customer_name" class="label">Full name</label>
                    <input id="customer_name" type="text" wire:model.blur="customer_name" autocomplete="name" placeholder="e.g. Abebe Kebede"
                           @class(['input', 'input-error' => $errors->has('customer_name')])>
                    @error('customer_name') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="customer_phone" class="label">Phone number</label>
                    <input id="customer_phone" type="tel" inputmode="tel" wire:model.blur="customer_phone" autocomplete="tel" placeholder="09XX XXX XXX"
                           @class(['input', 'input-error' => $errors->has('customer_phone')])>
                    @error('customer_phone') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="customer_email" class="label">Email <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="customer_email" type="email" inputmode="email" wire:model.blur="customer_email" autocomplete="email" placeholder="you@example.com"
                           @class(['input', 'input-error' => $errors->has('customer_email')])>
                    @error('customer_email') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>

                <div x-data="{ more: @js(filled($pickup_location) || filled($notes)) }">
                    <button type="button" x-show="!more" @click="more = true" class="text-sm font-semibold text-brand-700 hover:text-brand-800">
                        + Add pickup location or a note
                    </button>
                    <div x-show="more" x-collapse x-cloak class="space-y-4">
                        <div>
                            <label for="pickup_location" class="label">Pickup location <span class="font-normal text-ink-400">(optional)</span></label>
                            <input id="pickup_location" type="text" wire:model.blur="pickup_location" placeholder="Our office, hotel, airport…" class="input">
                        </div>
                        <div>
                            <label for="notes" class="label">Note <span class="font-normal text-ink-400">(optional)</span></label>
                            <textarea id="notes" rows="3" wire:model.blur="notes" placeholder="Trip details, special requests…" class="input resize-none"></textarea>
                        </div>
                    </div>
                </div>

                {{-- Honeypot: hidden from people, irresistible to bots --}}
                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                </div>

                @error('form')
                    <p class="rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700">{{ $message }}</p>
                @enderror

                <button type="submit" class="btn btn-primary btn-lg w-full" wire:loading.attr="disabled" wire:target="submit">
                    <svg wire:loading wire:target="submit" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span wire:loading.remove wire:target="submit">Request booking</span>
                    <span wire:loading wire:target="submit">Sending…</span>
                </button>
                <p class="text-center text-xs text-ink-500">
                    By sending this request you agree to our
                    <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-ink-700 underline underline-offset-2 hover:text-brand-700">rental terms</a>
                    and <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-ink-700 underline underline-offset-2 hover:text-brand-700">privacy policy</a>.
                </p>
            </form>
        @endif

        <ul class="mt-5 grid gap-2 text-xs text-ink-500">
            <li class="flex items-center gap-2"><x-heroicon-o-banknotes class="size-4 text-ink-400" /> No online payment needed to book</li>
            <li class="flex items-center gap-2"><x-heroicon-o-phone-arrow-down-left class="size-4 text-ink-400" /> We call you to confirm your booking</li>
        </ul>
    </div>
</div>
