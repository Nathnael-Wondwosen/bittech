@php
    $phone = setting('phone');
    $waAirport = whatsapp_url("Hello BitTech, I need an airport transfer.\nDate & time: \nFlight number: \nPickup / drop-off address: \nNumber of passengers: ");
    $waChauffeur = whatsapp_url("Hello BitTech, I would like to hire a car with a driver.\nDates: \nWhere to: \nNumber of passengers: ");
@endphp

<x-layouts.app title="Chauffeur Service & Airport Transfers" description="Hire a car with a professional driver in Addis Ababa, or book a transfer to and from Bole International Airport. Sedans, SUVs and minibuses.">
    <x-page-hero
        eyebrow="Chauffeur & airport"
        title="Sit back. We'll do the driving."
        subtitle="Airport transfers to and from Bole International Airport, and cars with professional drivers by the day, for business, events and trips across Ethiopia."
        :crumbs="['Car Rental' => route('vehicles.index'), 'Chauffeur & Airport' => null]"
        photo="images/journey/bole-airport.jpg"
        position="center 55%"
    >
        <div class="mt-8 flex animate-fade-up flex-wrap gap-3 [animation-delay:180ms]">
            @if ($waAirport)
                <a href="{{ $waAirport }}" target="_blank" rel="noopener" class="btn btn-primary btn-lg"><x-heroicon-o-paper-airplane class="size-5" /> Book an airport transfer</a>
            @endif
            <a href="#vehicles" class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15">Cars with driver</a>
        </div>
    </x-page-hero>

    {{-- ================================================================ TWO SERVICES --}}
    <section class="section">
        <div class="container-x grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ([
                [
                    'img' => 'journey/bole-airport.jpg', 'tag' => 'Airport transfer', 'title' => 'To and from Bole International Airport',
                    'text' => 'Arriving guests, visiting staff or your own flight: tell us the flight number and we plan the pickup around it.',
                    'points' => ['Pickup at arrivals or from your door', 'Room for luggage: sedans, SUVs and minibuses', 'Day and night, booked in advance'],
                    'cta' => 'Book a transfer', 'href' => $waAirport,
                ],
                [
                    'img' => 'journey/addis-skyline.jpg', 'tag' => 'Chauffeur by the day', 'title' => 'A car and driver, for as long as you need',
                    'text' => 'Meetings across the city, events, weddings or a trip out of town: your driver waits, parks and knows the way.',
                    'points' => ['Book online: switch on "Add a driver"', 'Daily driver fee shown before you book', 'Same driver for multi-day trips'],
                    'cta' => 'Ask about a chauffeur', 'href' => $waChauffeur,
                ],
            ] as $i => $service)
                <article class="group flex flex-col overflow-hidden rounded-[2rem] bg-white shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 120 }}ms">
                    <div class="relative aspect-[16/9] overflow-hidden">
                        <x-photo :path="'images/'.$service['img']" sizes="(min-width: 1024px) 600px, (max-width: 640px) 65vw, 100vw" alt="" loading="lazy" decoding="async" class="size-full object-cover transition duration-700 group-hover:scale-105" />
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-950/70 to-transparent"></div>
                        <span class="absolute bottom-5 left-6 rounded-full bg-brand-600 px-3.5 py-1 text-xs font-bold text-white shadow-glow">{{ $service['tag'] }}</span>
                    </div>
                    <div class="flex flex-1 flex-col p-7 sm:p-8">
                        <h2 class="text-2xl font-extrabold text-navy-900">{{ $service['title'] }}</h2>
                        <p class="mt-3 leading-relaxed text-ink-600">{{ $service['text'] }}</p>
                        <ul class="mt-5 flex-1 space-y-2.5 text-sm text-navy-900">
                            @foreach ($service['points'] as $point)
                                <li class="flex gap-2.5"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-600" />{{ $point }}</li>
                            @endforeach
                        </ul>
                        @if ($service['href'])
                            <a href="{{ $service['href'] }}" target="_blank" rel="noopener" class="btn btn-navy mt-7 self-start">{{ $service['cta'] }} <x-heroicon-m-arrow-right class="size-4" /></a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ================================================================ WHY A DRIVER --}}
    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Why hire a driver</p>
                <h2 class="h-section mt-4">Arrive relaxed, on time, every time</h2>
            </div>
            <div class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['icon' => 'heroicon-o-map', 'title' => 'Local knowledge', 'text' => 'Drivers who know Addis traffic, shortcuts and the roads beyond the city.'],
                    ['icon' => 'heroicon-o-identification', 'title' => 'No licence needed', 'text' => 'Perfect for visitors: just your ID or passport.'],
                    ['icon' => 'heroicon-o-briefcase', 'title' => 'Work on the way', 'text' => 'Take calls and prepare for meetings while someone else drives.'],
                    ['icon' => 'heroicon-o-shield-check', 'title' => 'Safe & careful', 'text' => 'Experienced, courteous drivers and well-maintained vehicles.'],
                ] as $i => $reason)
                    <div class="rounded-3xl bg-white p-7 text-center shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/40"><x-dynamic-component :component="$reason['icon']" class="size-6" /></span>
                        <h3 class="mt-5 font-extrabold text-navy-900">{{ $reason['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $reason['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ VEHICLES WITH DRIVER --}}
    @if ($vehicles->isNotEmpty())
        <section id="vehicles" class="section scroll-mt-24">
            <div class="container-x">
                <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end" data-reveal>
                    <div>
                        <p class="eyebrow">Available with driver</p>
                        <h2 class="h-section mt-4">Choose your vehicle</h2>
                        <p class="mt-3 max-w-xl text-ink-500">Prices shown are per day for the vehicle. The driver fee is added when you switch on "Add a driver" while booking.</p>
                    </div>
                    <a href="{{ route('rates') }}" wire:navigate.hover class="btn btn-outline shrink-0">See driver prices</a>
                </div>
                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($vehicles as $i => $vehicle)
                        <x-vehicle-card :vehicle="$vehicle" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================================================================ CTA --}}
    <section class="pb-20 sm:pb-28">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-[2rem] bg-navy-950 text-white shadow-lift" data-reveal>
                <x-photo path="images/journey/ethiopia-highlands.jpg" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover opacity-50" />
                <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/30"></div>
                <div class="relative px-7 py-12 sm:px-12 sm:py-16">
                    <p class="font-script text-3xl text-gold-300 sm:text-4xl">Going further?</p>
                    <h2 class="mt-2 max-w-xl text-3xl font-extrabold text-balance sm:text-4xl">Multi-day trips across Ethiopia, with a driver who knows the way</h2>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @if ($waChauffeur)
                            <a href="{{ $waChauffeur }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">Plan a trip on WhatsApp</a>
                        @endif
                        @if ($phone)
                            <a href="{{ tel_href($phone) }}" class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 hover:bg-white/15"><x-heroicon-o-phone class="size-5" /> {{ $phone }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
