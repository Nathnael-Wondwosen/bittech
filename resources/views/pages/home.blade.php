@php
    use Illuminate\Support\Number;

    $heroTitle = (string) setting('hero_title', 'Rent the right car in Addis Ababa');
    $words = explode(' ', $heroTitle);
    $accent = implode(' ', array_splice($words, -2));
    $lead = implode(' ', $words);
    $heroMedia = $heroVehicle?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $hours = (array) setting('opening_hours', []);

    $steps = [
        ['icon' => 'heroicon-o-magnifying-glass', 'title' => 'Choose your car', 'text' => 'Browse the fleet and compare prices, seats and features in seconds.'],
        ['icon' => 'heroicon-o-calendar-days', 'title' => 'Pick your dates', 'text' => 'See the exact total instantly — with or without a driver.'],
        ['icon' => 'heroicon-o-phone-arrow-down-left', 'title' => 'We confirm by phone', 'text' => 'Leave your name and number. Our team calls you to confirm. Done.'],
    ];

    $reasons = [
        ['icon' => 'heroicon-o-shield-check', 'title' => 'Well-maintained fleet', 'text' => 'Every vehicle is serviced and cleaned before each rental.'],
        ['icon' => 'heroicon-o-receipt-percent', 'title' => 'Clear, fair pricing', 'text' => 'The price you see is the price you pay — and it drops for weekly and monthly rentals.'],
        ['icon' => 'heroicon-o-user-circle', 'title' => 'Professional drivers', 'text' => 'Prefer not to drive? Add an experienced local driver to any booking.'],
        ['icon' => 'heroicon-o-building-office-2', 'title' => 'Business & NGO ready', 'text' => 'Long-term and fleet arrangements for companies, projects and organisations.'],
        ['icon' => 'heroicon-o-bolt', 'title' => 'Fast response', 'text' => 'Book online in under a minute and get a quick call back from our team.'],
        ['icon' => 'heroicon-o-map-pin', 'title' => 'Local & accessible', 'text' => 'Centrally located in Addis Ababa, easy to reach for pickup and return.'],
    ];

    $faqs = [
        ['q' => 'What do I need to rent a car?', 'a' => setting('booking_notice', 'A valid ID or passport and driving licence are required at pickup.')],
        ['q' => 'Can I rent a car with a driver?', 'a' => 'Yes. Just switch on “Add a driver” when booking and the driver fee is added to your total. Some larger vehicles always come with a driver.'],
        ['q' => 'Are there discounts for longer rentals?', 'a' => 'Yes. Many vehicles have a lower daily rate for rentals of 7 days or more, and again for 30 days or more. The booking form applies it automatically.'],
        ['q' => 'Do I pay online?', 'a' => 'No online payment is needed. You send a booking request, our team calls you to confirm the details and explains how to complete payment.'],
        ['q' => 'Can I change or cancel my booking?', 'a' => 'Of course — just call or WhatsApp us with your booking reference and we will help you.'],
    ];
@endphp

<x-layouts.app :description="setting('hero_subtitle')">
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'AutoRental',
                'name' => setting('company_name'),
                'description' => setting('about'),
                'url' => route('home'),
                'telephone' => setting('phone'),
                'email' => setting('email'),
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'Addis Ababa', 'addressCountry' => 'ET'],
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => setting('map_latitude'), 'longitude' => setting('map_longitude')],
                'priceRange' => 'ETB',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    {{-- ================================================================ HERO --}}
    <section class="relative -mt-[72px] overflow-hidden pt-[72px]">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-brand-50/80 via-white to-white"></div>
        <div class="pointer-events-none absolute inset-0 bg-grid mask-fade-b opacity-60"></div>
        <div class="pointer-events-none absolute -top-32 -right-32 size-[34rem] rounded-full bg-brand-300/30 blur-3xl"></div>
        <div class="pointer-events-none absolute top-40 -left-40 size-[26rem] rounded-full bg-amber-200/30 blur-3xl"></div>

        <div class="container-x relative grid items-center gap-12 pt-10 pb-12 sm:pt-16 lg:grid-cols-12 lg:gap-8 lg:pt-20 lg:pb-16">
            <div class="lg:col-span-6">
                <p class="eyebrow animate-fade-up">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-500 opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-brand-600"></span></span>
                    Car rental · Addis Ababa
                </p>
                <h1 class="h-display mt-6 animate-fade-up [animation-delay:80ms]">
                    {{ $lead }}
                    <span class="bg-gradient-to-r from-brand-600 via-brand-500 to-sky-500 bg-clip-text text-transparent">{{ $accent }}</span>
                </h1>
                <p class="mt-6 max-w-xl animate-fade-up text-lg leading-relaxed text-ink-600 [animation-delay:160ms]">
                    {{ setting('hero_subtitle') }}
                </p>
                <div class="mt-9 flex animate-fade-up flex-col gap-3 [animation-delay:240ms] sm:flex-row">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg">
                        Browse vehicles <x-heroicon-m-arrow-right class="size-5" />
                    </a>
                    <a href="{{ route('services') }}" wire:navigate class="btn btn-light btn-lg">Explore services</a>
                </div>

                <dl class="mt-12 grid max-w-lg animate-fade-up grid-cols-3 gap-4 sm:gap-6 [animation-delay:320ms]">
                    <div>
                        <dt class="text-xs font-medium text-ink-500">Vehicles</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-950 sm:text-2xl">{{ $fleetCount }}+</dd>
                    </div>
                    <div class="border-l border-ink-200 pl-4 sm:pl-6">
                        <dt class="text-xs font-medium text-ink-500">From</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-950 sm:text-2xl">{{ Number::abbreviate((float) $lowestRate) }} <span class="text-sm font-bold text-ink-500">ETB</span></dd>
                    </div>
                    <div class="border-l border-ink-200 pl-4 sm:pl-6">
                        <dt class="text-xs font-medium text-ink-500">Driver</dt>
                        <dd class="mt-1 text-xl font-extrabold text-ink-950 sm:text-2xl">Optional</dd>
                    </div>
                </dl>
            </div>

            {{-- Visual --}}
            <div class="relative lg:col-span-6">
                <div class="relative overflow-hidden rounded-[2.5rem] bg-ink-950 p-6 shadow-lift sm:p-10">
                    <div class="pointer-events-none absolute inset-0 bg-grid-light"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-1/2 h-64 w-[120%] -translate-x-1/2 rounded-[100%] bg-brand-600/50 blur-3xl"></div>
                    <div class="relative flex aspect-[4/3] items-center justify-center">
                        @if ($heroMedia)
                            <img src="{{ $heroMedia->getUrl('large') }}" srcset="{{ $heroMedia->getUrl('card') }} 800w, {{ $heroMedia->getUrl('large') }} 1600w"
                                 sizes="(min-width: 1024px) 600px, 100vw" width="1600" height="1067" fetchpriority="high"
                                 alt="{{ $heroVehicle->full_name }}" class="size-full rounded-3xl object-cover">
                        @else
                            <x-vehicle-illustration :category="$heroVehicle?->category" class="w-full max-w-lg animate-float drop-shadow-2xl" />
                        @endif
                    </div>
                </div>

                @if ($heroVehicle)
                    <a href="{{ route('vehicles.show', $heroVehicle) }}" wire:navigate
                       class="absolute -bottom-6 left-4 flex items-center gap-4 rounded-2xl bg-white/95 p-4 pr-6 shadow-lift ring-1 ring-ink-100 backdrop-blur transition hover:-translate-y-0.5 sm:left-8">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 text-white"><x-heroicon-o-key class="size-5" /></span>
                        <span>
                            <span class="block text-sm font-bold text-ink-950">{{ $heroVehicle->name }}</span>
                            <span class="block text-xs text-ink-500">{{ Number::format((float) $heroVehicle->daily_rate) }} ETB / day</span>
                        </span>
                    </a>
                @endif
                <div class="absolute -top-4 right-4 hidden items-center gap-2 rounded-2xl bg-white/95 px-4 py-3 shadow-lift ring-1 ring-ink-100 backdrop-blur sm:flex">
                    <span class="flex size-8 items-center justify-center rounded-full bg-emerald-50"><x-heroicon-s-check-badge class="size-5 text-emerald-600" /></span>
                    <span class="text-sm font-bold text-ink-900">Book in under a minute</span>
                </div>
            </div>
        </div>

        {{-- Quick search --}}
        <div class="container-x relative pb-16 sm:pb-20">
            <form action="{{ route('vehicles.index') }}" method="get" class="card grid gap-3 p-3 sm:grid-cols-2 sm:p-4 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end" data-reveal>
                <div class="rounded-2xl px-3 py-2 transition hover:bg-ink-50">
                    <label for="s-from" class="block text-xs font-bold text-ink-500">Pickup date</label>
                    <input id="s-from" name="from" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDay()->toDateString() }}"
                           class="mt-1 w-full border-0 bg-transparent p-0 text-base font-semibold text-ink-950 focus:ring-0 focus:outline-none">
                </div>
                <div class="rounded-2xl px-3 py-2 transition hover:bg-ink-50 lg:border-l lg:border-ink-100">
                    <label for="s-to" class="block text-xs font-bold text-ink-500">Return date</label>
                    <input id="s-to" name="to" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDays(4)->toDateString() }}"
                           class="mt-1 w-full border-0 bg-transparent p-0 text-base font-semibold text-ink-950 focus:ring-0 focus:outline-none">
                </div>
                <div class="rounded-2xl px-3 py-2 transition hover:bg-ink-50 sm:col-span-2 lg:col-span-1 lg:border-l lg:border-ink-100">
                    <label for="s-cat" class="block text-xs font-bold text-ink-500">Vehicle type</label>
                    <select id="s-cat" name="category" class="mt-1 w-full border-0 bg-transparent p-0 text-base font-semibold text-ink-950 focus:ring-0 focus:outline-none">
                        <option value="">Any type</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-lg sm:col-span-2 lg:col-span-1 lg:h-full">
                    <x-heroicon-o-magnifying-glass class="size-5" /> Find available cars
                </button>
            </form>
        </div>
    </section>

    {{-- ================================================================ HOW IT WORKS --}}
    <section class="section pt-8 sm:pt-10 lg:pt-12">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Simple booking</p>
                <h2 class="h-section mt-4">Your car in three easy steps</h2>
                <p class="mt-4 text-lg text-ink-600">No accounts, no online payment, no paperwork online. Just choose, request and drive.</p>
            </div>
            <ol class="relative mt-14 grid gap-6 md:grid-cols-3">
                <div class="pointer-events-none absolute top-10 right-[16%] left-[16%] hidden h-px border-t-2 border-dashed border-ink-200 md:block" aria-hidden="true"></div>
                @foreach ($steps as $i => $step)
                    <li class="relative card p-7 text-center transition hover:-translate-y-1 hover:shadow-lift" data-reveal style="--reveal-delay: {{ $i * 120 }}ms">
                        <div class="relative mx-auto flex size-16 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-glow">
                            <x-dynamic-component :component="$step['icon']" class="size-7" />
                            <span class="absolute -top-2 -right-2 flex size-7 items-center justify-center rounded-full bg-ink-950 text-xs font-bold text-white ring-4 ring-white">{{ $i + 1 }}</span>
                        </div>
                        <h3 class="mt-6 text-lg font-bold text-ink-950">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================================================================ FEATURED VEHICLES --}}
    <section class="section bg-ink-50/70">
        <div class="container-x">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" data-reveal>
                <div class="max-w-2xl">
                    <p class="eyebrow">Our fleet</p>
                    <h2 class="h-section mt-4">Featured vehicles for rent</h2>
                    <p class="mt-4 text-lg text-ink-600">From economical sedans to rugged pickups and group minibuses.</p>
                </div>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-dark shrink-0">
                    View all vehicles <x-heroicon-m-arrow-right class="size-4" />
                </a>
            </div>

            <div class="-mx-4 mt-8 flex gap-2 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0" data-reveal>
                @foreach ($categories as $cat)
                    <a href="{{ route('vehicles.index', ['category' => $cat->slug]) }}" wire:navigate
                       class="chip shrink-0 bg-white px-4 py-2 text-sm text-ink-700 ring-1 ring-ink-200 transition hover:text-brand-700 hover:ring-brand-300">
                        {{ $cat->name }} <span class="text-ink-400">{{ $cat->vehicles_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $i => $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ WHY US --}}
    <section class="relative overflow-hidden bg-ink-950 py-16 text-white sm:py-20 lg:py-28">
        <div class="pointer-events-none absolute inset-0 bg-grid-light"></div>
        <div class="pointer-events-none absolute -top-40 -right-20 size-[30rem] rounded-full bg-brand-600/30 blur-3xl"></div>
        <div class="container-x relative">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-4" data-reveal>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-bold tracking-wider text-brand-200 uppercase ring-1 ring-white/10">Why Bittech</p>
                    <h2 class="mt-4 text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl">Driving made dependable</h2>
                    <p class="mt-4 text-lg leading-relaxed text-ink-300">
                        We keep things simple: good cars, honest prices and people who pick up the phone.
                    </p>
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg mt-8">Find your car</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
                    @foreach ($reasons as $i => $reason)
                        <div class="rounded-3xl bg-white/[0.04] p-6 ring-1 ring-white/10 transition hover:bg-white/[0.07]" data-reveal style="--reveal-delay: {{ ($i % 2) * 100 }}ms">
                            <div class="flex size-12 items-center justify-center rounded-2xl bg-brand-600/20 text-brand-300 ring-1 ring-brand-400/20">
                                <x-dynamic-component :component="$reason['icon']" class="size-6" />
                            </div>
                            <h3 class="mt-5 text-lg font-bold">{{ $reason['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-300">{{ $reason['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ SERVICES --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">What we do</p>
                <h2 class="h-section mt-4">More than car rental</h2>
                <p class="mt-4 text-lg text-ink-600">{{ setting('company_name') }} works across four business sectors.</p>
            </div>
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $i => $service)
                    <a href="{{ route('services') }}#{{ $service->slug }}" wire:navigate
                       class="group card relative flex flex-col overflow-hidden p-7 transition hover:-translate-y-1 hover:shadow-lift hover:ring-brand-200"
                       data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <div class="absolute -top-10 -right-10 size-32 rounded-full bg-brand-50 transition group-hover:scale-125"></div>
                        <div class="relative flex size-14 items-center justify-center rounded-2xl bg-ink-950 text-white transition group-hover:bg-brand-600">
                            <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-7" />
                        </div>
                        <h3 class="relative mt-6 text-lg font-bold text-ink-950">{{ $service->title }}</h3>
                        <p class="relative mt-2 flex-1 text-sm leading-relaxed text-ink-600">{{ $service->summary }}</p>
                        <span class="relative mt-6 inline-flex items-center gap-1.5 text-sm font-bold text-brand-700">
                            Learn more <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" />
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ ABOUT --}}
    <section id="about" class="section bg-ink-50/70">
        <div class="container-x grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div class="relative" data-reveal>
                <div class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-600 to-brand-900 p-10 text-white shadow-lift sm:p-12">
                    <div class="pointer-events-none absolute inset-0 bg-grid-light"></div>
                    <x-heroicon-o-building-office-2 class="relative size-12 text-brand-200" />
                    <p class="relative mt-8 text-2xl leading-snug font-bold sm:text-3xl">“{{ setting('vision') }}”</p>
                    <p class="relative mt-6 text-sm font-semibold text-brand-200">Our vision</p>
                </div>
                <div class="absolute -right-2 -bottom-8 max-w-[16rem] rounded-2xl bg-white p-5 shadow-lift ring-1 ring-ink-100 sm:-right-6">
                    <p class="text-xs font-bold tracking-wider text-ink-500 uppercase">Registered company</p>
                    <p class="mt-1 font-mono text-sm font-bold text-ink-950">{{ setting('registration_no') }}</p>
                </div>
            </div>
            <div data-reveal style="--reveal-delay: 120ms">
                <p class="eyebrow">About us</p>
                <h2 class="h-section mt-4">{{ setting('company_name') }}</h2>
                <p class="mt-6 text-lg leading-relaxed text-ink-600">{{ setting('about') }}</p>
                <div class="mt-8 rounded-3xl bg-white p-6 ring-1 ring-ink-100">
                    <div class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-heroicon-o-flag class="size-5" /></span>
                        <div>
                            <h3 class="font-bold text-ink-950">Our mission</h3>
                            <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ setting('mission') }}</p>
                        </div>
                    </div>
                </div>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('contact') }}" wire:navigate class="btn btn-dark">Get in touch</a>
                    <a href="{{ route('services') }}" wire:navigate class="btn btn-light">Our services</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ FAQ --}}
    <section class="section">
        <div class="container-x grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4" data-reveal>
                <p class="eyebrow">FAQ</p>
                <h2 class="h-section mt-4">Good to know</h2>
                <p class="mt-4 text-lg text-ink-600">Can't find your answer? Call or WhatsApp us — we're happy to help.</p>
            </div>
            <div class="divide-y divide-ink-100 rounded-3xl ring-1 ring-ink-100 lg:col-span-8" x-data="{ open: 0 }" data-reveal>
                @foreach ($faqs as $i => $faq)
                    <div>
                        <button type="button" class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="(open === {{ $i }}).toString()">
                            <span class="font-bold text-ink-950">{{ $faq['q'] }}</span>
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ink-50 transition" :class="open === {{ $i }} && 'rotate-45 bg-brand-600 text-white'">
                                <x-heroicon-m-plus class="size-4" />
                            </span>
                        </button>
                        <div x-show="open === {{ $i }}" x-collapse @if ($i !== 0) x-cloak @endif>
                            <p class="px-6 pb-6 leading-relaxed text-ink-600">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ CTA --}}
    <section class="pb-16 sm:pb-20 lg:pb-28">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 px-6 py-14 text-center text-white shadow-lift sm:px-12 sm:py-20" data-reveal>
                <div class="pointer-events-none absolute inset-0 bg-grid-light"></div>
                <div class="pointer-events-none absolute -top-24 left-1/2 size-80 -translate-x-1/2 rounded-full bg-white/20 blur-3xl"></div>
                <h2 class="relative text-3xl font-extrabold tracking-tight sm:text-5xl">Need a car today?</h2>
                <p class="relative mx-auto mt-4 max-w-xl text-lg text-brand-100">Call us, message us on WhatsApp, or book online in under a minute.</p>
                <div class="relative mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-lg bg-white text-ink-950 hover:-translate-y-0.5 hover:bg-ink-50">Book online</a>
                    <a href="{{ tel_href(setting('phone')) }}" class="btn btn-lg bg-white/10 text-white ring-1 ring-white/30 hover:bg-white/20"><x-heroicon-o-phone class="size-5" /> {{ setting('phone') }}</a>
                    @if ($wa = whatsapp_url('Hello Bittech, I would like to rent a car.'))
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ CONTACT STRIP --}}
    <section class="border-t border-ink-100 bg-white py-16">
        <div class="container-x grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $contacts = [
                    ['icon' => 'heroicon-o-map-pin', 'title' => 'Visit us', 'lines' => [setting('address')]],
                    ['icon' => 'heroicon-o-phone', 'title' => 'Call us', 'lines' => [setting('phone')], 'href' => tel_href(setting('phone'))],
                    ['icon' => 'heroicon-o-envelope', 'title' => 'Email us', 'lines' => [setting('email')], 'href' => 'mailto:'.setting('email')],
                    ['icon' => 'heroicon-o-clock', 'title' => 'Opening hours', 'lines' => collect($hours)->map(fn ($h) => ($h['days'] ?? '').': '.($h['hours'] ?? ''))->all()],
                ];
            @endphp
            @foreach ($contacts as $i => $c)
                <div class="flex gap-4" data-reveal style="--reveal-delay: {{ $i * 80 }}ms">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                        <x-dynamic-component :component="$c['icon']" class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-bold text-ink-950">{{ $c['title'] }}</h3>
                        @foreach ($c['lines'] as $line)
                            @if (isset($c['href']))
                                <a href="{{ $c['href'] }}" class="mt-1 block text-sm break-words text-ink-600 hover:text-brand-700">{{ $line }}</a>
                            @else
                                <p class="mt-1 text-sm text-ink-600">{{ $line }}</p>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
