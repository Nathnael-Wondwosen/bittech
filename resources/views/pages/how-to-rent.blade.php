@php
    $wa = whatsapp_url('Hello BitTech, I have a question about renting a car.');
    $phone = setting('phone');
    $notice = setting('booking_notice');

    $steps = [
        ['icon' => 'heroicon-o-magnifying-glass', 'title' => 'Choose your car', 'text' => 'Browse the fleet and compare prices. Every car shows its daily, weekly and monthly rate.'],
        ['icon' => 'heroicon-o-calendar-days', 'title' => 'Send a request', 'text' => 'Pick your dates and pickup location, add a driver if you like, and see the total before you send.'],
        ['icon' => 'heroicon-o-phone-arrow-down-left', 'title' => 'We confirm', 'text' => 'Our team calls or sends an SMS to confirm the details and explain payment. Nothing is paid online.'],
        ['icon' => 'heroicon-o-key', 'title' => 'Pick up & drive', 'text' => 'Bring your documents, pay and collect the car. Return it on the agreed date with the same fuel level.'],
    ];

    $rules = [
        ['icon' => 'heroicon-o-fire', 'title' => 'Fuel', 'text' => 'Return the vehicle with the same fuel level as at pickup.'],
        ['icon' => 'heroicon-o-map', 'title' => 'Trips outside Addis', 'text' => 'Travel outside Addis Ababa must be agreed with us before pickup.'],
        ['icon' => 'heroicon-o-clock', 'title' => 'Late return & extensions', 'text' => 'Late returns may be charged an extra day. Need more time? Contact us before your return date.'],
        ['icon' => 'heroicon-o-exclamation-triangle', 'title' => 'Accidents & breakdowns', 'text' => 'Call us immediately and do not authorise repairs without our approval.'],
        ['icon' => 'heroicon-o-document-text', 'title' => 'Traffic fines', 'text' => 'Fines and penalties during the rental are the renter\'s responsibility.'],
        ['icon' => 'heroicon-o-x-circle', 'title' => 'Cancellation', 'text' => 'Cancel free of charge before handover by calling or messaging our office.'],
    ];
@endphp

<x-layouts.app title="How to Rent a Car" description="Requirements and steps for renting a car in Addis Ababa: documents, deposit, payment, fuel, trips outside Addis and cancellation.">
    <x-page-hero
        eyebrow="How to rent"
        title="Renting a car, step by step"
        subtitle="Everything you need to know before you book: what to bring, how payment works and the few rules that keep every trip smooth."
        :crumbs="['Car Rental' => route('vehicles.index'), 'How to Rent' => null]"
        photo="images/sections/corolla-interior.jpg"
        position="center 40%"
    />

    {{-- ================================================================ STEPS --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Four simple steps</p>
                <h2 class="h-section mt-4">From request to keys in hand</h2>
            </div>

            <ol class="relative mt-14 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                <div class="absolute top-8 right-[12%] left-[12%] hidden h-px bg-gradient-to-r from-brand-200 via-navy-200 to-brand-200 lg:block" aria-hidden="true"></div>
                @foreach ($steps as $i => $step)
                    <li class="relative text-center" data-reveal style="--reveal-delay: {{ $i * 110 }}ms">
                        <span class="relative mx-auto flex size-16 items-center justify-center rounded-2xl bg-navy-800 text-white shadow-lift ring-8 ring-white">
                            <x-dynamic-component :component="$step['icon']" class="size-7" />
                            <span class="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-brand-600 text-[11px] font-extrabold">{{ $i + 1 }}</span>
                        </span>
                        <h3 class="mt-6 text-lg font-extrabold text-navy-900">{{ $step['title'] }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-ink-500">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================================================================ REQUIREMENTS --}}
    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="grid grid-cols-1 gap-12 lg:grid-cols-[0.8fr_1.6fr]">
                <div data-reveal>
                    <p class="eyebrow">Requirements</p>
                    <h2 class="h-section mt-4">What to bring at pickup</h2>
                    <p class="mt-4 text-ink-600">Have these ready and pickup takes just a few minutes.</p>
                    @if ($notice)
                        <div class="mt-8 flex gap-3 rounded-2xl bg-white p-5 shadow-card ring-1 ring-brand-100">
                            <x-heroicon-s-megaphone class="mt-0.5 size-5 shrink-0 text-brand-600" />
                            <p class="text-sm leading-relaxed text-navy-900">{{ $notice }}</p>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ([
                        ['icon' => 'heroicon-o-identification', 'title' => 'Living in Ethiopia', 'items' => ['Valid national ID / kebele ID', 'Valid Ethiopian driving licence for the vehicle class']],
                        ['icon' => 'heroicon-o-globe-europe-africa', 'title' => 'Visiting Ethiopia', 'items' => ['Valid passport', 'Driving licence; an international driving permit may be required, so ask us']],
                        ['icon' => 'heroicon-o-banknotes', 'title' => 'Payment & deposit', 'items' => ['Rental price paid at or before pickup', 'Refundable security deposit for some vehicles, shown on each car']],
                        ['icon' => 'heroicon-o-user-group', 'title' => 'Renting with a driver?', 'items' => ['No driving licence needed, just your ID or passport', 'Our experienced driver handles the roads and parking']],
                    ] as $i => $card)
                        <div class="rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                            <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-dynamic-component :component="$card['icon']" class="size-6" /></span>
                            <h3 class="mt-5 font-extrabold text-navy-900">{{ $card['title'] }}</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink-600">
                                @foreach ($card['items'] as $item)
                                    <li class="flex gap-2"><x-heroicon-m-check class="mt-0.5 size-4 shrink-0 text-emerald-600" />{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ ON THE ROAD --}}
    <section class="section">
        <div class="container-x">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end" data-reveal>
                <div>
                    <p class="eyebrow">During your rental</p>
                    <h2 class="h-section mt-4">A few simple rules</h2>
                </div>
                <a href="{{ route('terms') }}" wire:navigate.hover class="btn btn-outline shrink-0">Read the full terms</a>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-px overflow-hidden rounded-3xl bg-navy-100 ring-1 ring-navy-100 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rules as $i => $rule)
                    <div class="bg-white p-7 transition hover:bg-navy-50/40" data-reveal style="--reveal-delay: {{ ($i % 3) * 80 }}ms">
                        <x-dynamic-component :component="$rule['icon']" class="size-6 text-brand-600" />
                        <h3 class="mt-4 font-extrabold text-navy-900">{{ $rule['title'] }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-500">{{ $rule['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ CTA --}}
    <section class="pb-20 sm:pb-28">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-[2rem] bg-hero px-7 py-12 text-white shadow-lift sm:px-12 sm:py-14" data-reveal>
                <div class="pointer-events-none absolute -right-20 -bottom-24 size-80 rounded-full bg-brand-600/25 blur-3xl"></div>
                <div class="relative grid grid-cols-1 gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-center">
                    <div>
                        <h2 class="text-3xl font-extrabold text-balance sm:text-4xl">Ready to book?</h2>
                        <p class="mt-3 max-w-lg text-white/75">Check prices for your dates in seconds, or ask us anything first.</p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:justify-end">
                        <a href="{{ route('vehicles.index') }}" wire:navigate.hover class="btn btn-primary btn-lg">Find a car</a>
                        <a href="{{ route('rates') }}" wire:navigate.hover class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 hover:bg-white/15">See all rates</a>
                        @if ($wa)
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
