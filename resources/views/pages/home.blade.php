@php
    use Illuminate\Support\Number;

    $heroImage = setting_image('hero_image');
    $aboutImage = setting_image('about_image');
    $social = array_filter((array) setting('social', []));
    $testimonials = array_values(array_filter((array) setting('testimonials', []), fn ($t) => filled($t['quote'] ?? null)));
    $phone = setting('phone');
    $wa = whatsapp_url('Hello BitTech, I would like to rent a car.');

    $plans = [
        ['no' => '01', 'title' => 'Daily Rental', 'text' => 'Perfect for meetings, airport runs, weddings and short trips around Addis Ababa.'],
        ['no' => '02', 'title' => 'Weekly Rental', 'text' => 'Seven days or more? A lower daily rate is applied automatically.'],
        ['no' => '03', 'title' => 'Monthly Rental', 'text' => 'The best value for projects, NGOs and long stays: our lowest daily rate.'],
    ];

    $reasons = [
        ['icon' => 'heroicon-o-calendar-days', 'title' => 'Flexible Rentals', 'text' => 'Rent by the day, week or month, self-drive or with an experienced driver.'],
        ['icon' => 'heroicon-o-bolt', 'title' => 'Easy Booking', 'text' => 'Pick your dates, see the price and send your request in under a minute.'],
        ['icon' => 'heroicon-o-squares-2x2', 'title' => 'Wide Selection', 'text' => 'Sedans, SUVs, pickups and minibuses for every trip and team size.'],
        ['icon' => 'heroicon-o-shield-check', 'title' => 'Well-Maintained', 'text' => 'Every vehicle is serviced and cleaned before each rental.'],
        ['icon' => 'heroicon-o-receipt-percent', 'title' => 'Clear Pricing', 'text' => 'The total is shown before you book, with no hidden extras.'],
        ['icon' => 'heroicon-o-building-office-2', 'title' => 'Business Ready', 'text' => 'Long-term and fleet arrangements for companies and organisations.'],
    ];

    $trips = [
        ['img' => 'bole-airport', 'title' => 'Airport transfers', 'place' => 'Bole International Airport', 'text' => 'Meet arriving guests or catch your flight on time, day or night.', 'car' => 'Sedan or SUV'],
        ['img' => 'addis-skyline', 'title' => 'City & business', 'place' => 'Addis Ababa', 'text' => 'Meetings, events and errands across the city, self-drive or with a driver.', 'car' => 'Sedan'],
        ['img' => 'entoto-park', 'title' => 'Day trips', 'place' => 'Entoto Park', 'text' => 'Fresh air, forest walks and city views, just above Addis.', 'car' => 'SUV'],
        ['img' => 'rift-valley', 'title' => 'Lakes & weekends', 'place' => 'Rift Valley lakes', 'text' => 'Bishoftu, Langano and beyond, with room for the whole family.', 'car' => 'SUV or minibus'],
        ['img' => 'ethiopia-highlands', 'title' => 'Long-distance travel', 'place' => 'Ethiopian highlands', 'text' => 'Rough roads and long distances call for a sturdy 4×4.', 'car' => 'SUV or pickup'],
    ];

    $faqs = [
        ['q' => 'What do I need to rent a car?', 'a' => setting('booking_notice', 'A valid ID or passport and driving licence are required at pickup.')],
        ['q' => 'Can I rent a car with a driver?', 'a' => 'Yes. Switch on “Add a driver” when booking and the driver fee is added to your total. Some larger vehicles always come with a driver.'],
        ['q' => 'Are there discounts for longer rentals?', 'a' => 'Yes. Many vehicles have a lower daily rate for 7 days or more, and again for 30 days or more. The booking form applies it automatically.'],
        ['q' => 'Do I pay online?', 'a' => 'No. You send a booking request, our team confirms it with you and explains how to pay.'],
        ['q' => 'Can I change or cancel my booking?', 'a' => 'Yes. Call or WhatsApp us with your booking reference and we will help you.'],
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
    <section @class(['relative overflow-hidden text-white', 'bg-hero' => ! $heroImage, 'bg-navy-950' => $heroImage])>
        @if ($heroImage)
            {{-- Real photo, uploaded under Website settings → Home page → Hero photo --}}
            <img src="{{ $heroImage }}" alt="" fetchpriority="high" decoding="async"
                 class="absolute inset-0 size-full object-cover object-[70%_center]">
            <div class="hero-photo-shade absolute inset-0"></div>
        @else
            <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-[0.12] mask-fade-b"></div>
        @endif

        <div @class([
            'container-x relative grid items-center gap-12 pt-14 pb-28 sm:pb-32 lg:pt-20 lg:pb-40',
            'lg:grid-cols-[1.05fr_1fr]' => ! $heroImage,
            'min-h-[560px] lg:min-h-[640px]' => $heroImage,
        ])>
            {{-- Copy --}}
            <div class="max-w-xl text-center lg:text-left">
                <p class="inline-flex animate-fade-up items-center gap-3 text-xs font-bold tracking-[0.3em] text-white/75 uppercase sm:text-sm">
                    <span class="h-0.5 w-8 rounded-full bg-brand-500"></span>Welcome to
                </p>
                <h1 class="mt-4 animate-fade-up text-4xl leading-[1.05] font-extrabold tracking-tight [animation-delay:60ms] sm:text-5xl xl:text-[3.6rem]">
                    {{ setting('hero_title', 'BitTech Car Rental') }}
                </h1>
                @if ($script = setting('hero_script'))
                    <p class="mt-2 animate-fade-up font-script text-3xl font-bold text-gold-300 [animation-delay:120ms] sm:text-4xl">{{ $script }}</p>
                @endif
                <p class="mx-auto mt-5 max-w-lg animate-fade-up text-base leading-relaxed text-white/75 [animation-delay:160ms] lg:mx-0">
                    {{ setting('hero_subtitle') }}
                </p>

                <ul class="mt-7 flex animate-fade-up flex-wrap justify-center gap-2 text-sm text-white/90 [animation-delay:200ms] lg:justify-start">
                    @foreach (['Self-drive', 'With driver', 'Weekly & monthly rates', 'Vehicles for sale'] as $line)
                        <li class="inline-flex items-center gap-1.5 rounded-full bg-white/[0.07] px-3.5 py-1.5 ring-1 ring-white/15 backdrop-blur-sm">
                            <x-heroicon-s-check-circle class="size-4 text-brand-400" />{{ $line }}
                        </li>
                    @endforeach
                </ul>

                <div class="mt-9 flex animate-fade-up flex-wrap justify-center gap-3 [animation-delay:240ms] lg:justify-start">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg shadow-lg shadow-brand-600/30">
                        Book a car <x-heroicon-m-arrow-right class="size-5" />
                    </a>
                    @if ($phone)
                        <a href="{{ tel_href($phone) }}" class="btn btn-lg bg-white/[0.06] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15">
                            <x-heroicon-o-phone class="size-5" /> {{ $phone }}
                        </a>
                    @endif
                </div>

                @if ($social)
                    <div class="mt-8 hidden items-center gap-3 text-xs font-semibold text-white/60 lg:flex">
                        Follow us
                        @foreach ($social as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}"
                               class="flex size-7 items-center justify-center rounded-full bg-white/10 text-[10px] font-bold uppercase ring-1 ring-white/20 transition hover:bg-white hover:text-brand-600">{{ substr($network, 0, 2) }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Cars (only without a photo) --}}
            @unless ($heroImage)
                <div class="relative animate-fade-up [animation-delay:200ms]">
                    <div class="absolute inset-x-6 bottom-6 h-1/2 rounded-full bg-navy-500/30 blur-3xl"></div>
                    <x-car-visual :vehicle="$heroVehicle" pair eager dark class="relative mx-auto w-full max-w-xl lg:max-w-none" />
                    @if ($heroVehicle?->hasMedia(\App\Models\Vehicle::MEDIA_GALLERY))
                        <a href="{{ route('vehicles.show', $heroVehicle) }}" wire:navigate
                           class="absolute -bottom-5 left-5 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-navy-900 shadow-lift transition hover:-translate-y-0.5 sm:left-8">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-heroicon-o-key class="size-5" /></span>
                            <span class="leading-tight">
                                <span class="block text-sm font-extrabold">{{ $heroVehicle->make }} {{ $heroVehicle->model }}</span>
                                <span class="block text-xs text-ink-500">From <strong class="text-brand-600">{{ Number::format((float) $heroVehicle->daily_rate) }} ETB</strong> / day</span>
                            </span>
                        </a>
                    @endif
                </div>
            @endunless
        </div>

        {{-- White sweep --}}
        <svg class="absolute inset-x-0 bottom-0 h-16 w-full text-white sm:h-24 lg:h-32" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 160V96C320 170 760 120 1080 56 1240 24 1360 8 1440 0v160Z" fill="currentColor" />
        </svg>
    </section>

    {{-- ================================================================ WELCOME + QUICK LINKS --}}
    <section class="relative bg-white">
        <div class="container-x">
            <p class="-mt-4 mb-6 hidden text-right text-xs font-medium text-ink-500 lg:block">
                <x-heroicon-s-map-pin class="mr-1 inline size-3.5 text-brand-600" />{{ setting('address') }}
            </p>

            <div class="grid items-center gap-8 lg:grid-cols-[1fr_auto]">
                <div data-reveal>
                    <h2 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">Welcome to <span class="text-brand-600">BitTech</span></h2>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-500">
                        <span class="inline-flex items-center gap-1.5"><x-heroicon-o-globe-alt class="size-4 text-brand-600" />{{ str(config('app.url'))->after('://') }}</span>
                        @if ($phone)
                            <a href="{{ tel_href($phone) }}" class="inline-flex items-center gap-1.5 hover:text-brand-600"><x-heroicon-o-phone class="size-4 text-brand-600" />{{ $phone }}</a>
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 sm:gap-4">
                    @foreach ([
                        ['icon' => 'heroicon-o-key', 'label' => 'Rental Car', 'sub' => 'Self-drive', 'href' => route('vehicles.index')],
                        ['icon' => 'heroicon-o-user-circle', 'label' => 'With Driver', 'sub' => 'Chauffeured', 'href' => route('vehicles.index')],
                        ['icon' => 'heroicon-o-tag', 'label' => 'Cars for Sale', 'sub' => 'Buy a vehicle', 'href' => route('vehicles.index', ['listing' => 'sale'])],
                    ] as $i => $q)
                        <a href="{{ $q['href'] }}" wire:navigate data-reveal style="--reveal-delay: {{ $i * 90 }}ms"
                           class="group flex w-full flex-col items-center justify-center rounded-2xl bg-white px-3 py-5 text-center shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1 hover:ring-brand-200 sm:w-36">
                            <x-dynamic-component :component="$q['icon']" class="size-6 text-brand-600 transition group-hover:scale-110" />
                            <span class="mt-2.5 text-[13px] font-bold text-navy-900">{{ $q['label'] }}</span>
                            <span class="text-[11px] text-ink-500">{{ $q['sub'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Quick availability search --}}
            <form action="{{ route('vehicles.index') }}" method="get" data-reveal
                  class="mt-10 grid gap-2 rounded-3xl bg-navy-800 p-2.5 text-white shadow-lift sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
                <div class="rounded-2xl px-4 py-2.5 transition hover:bg-white/5">
                    <label for="s-from" class="block text-[11px] font-bold tracking-wider text-navy-200 uppercase">Pickup date</label>
                    <input id="s-from" name="from" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDay()->toDateString() }}"
                           class="mt-0.5 w-full border-0 bg-transparent p-0 text-base font-semibold text-white [color-scheme:dark] focus:ring-0 focus:outline-none">
                </div>
                <div class="rounded-2xl px-4 py-2.5 transition hover:bg-white/5 lg:border-l lg:border-white/10">
                    <label for="s-to" class="block text-[11px] font-bold tracking-wider text-navy-200 uppercase">Return date</label>
                    <input id="s-to" name="to" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDays(4)->toDateString() }}"
                           class="mt-0.5 w-full border-0 bg-transparent p-0 text-base font-semibold text-white [color-scheme:dark] focus:ring-0 focus:outline-none">
                </div>
                <div class="rounded-2xl px-4 py-2.5 transition hover:bg-white/5 sm:col-span-2 lg:col-span-1 lg:border-l lg:border-white/10">
                    <label for="s-cat" class="block text-[11px] font-bold tracking-wider text-navy-200 uppercase">Vehicle type</label>
                    <select id="s-cat" name="category" class="mt-0.5 w-full border-0 bg-transparent p-0 text-base font-semibold text-white focus:ring-0 focus:outline-none">
                        <option value="" class="text-ink-900">Any type</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}" class="text-ink-900">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-lg sm:col-span-2 lg:col-span-1">
                    <x-heroicon-o-magnifying-glass class="size-5" /> Find available cars
                </button>
            </form>
        </div>
    </section>

    {{-- ================================================================ ABOUT --}}
    <section id="about" class="section scroll-mt-20">
        <div class="container-x grid items-center gap-14 lg:grid-cols-2 lg:gap-16">
            {{-- Visual block --}}
            <div class="relative mx-auto w-full max-w-lg" data-reveal>
                <div class="relative z-10 max-w-[45%]">
                    <p class="text-3xl leading-tight font-extrabold text-navy-900 sm:text-4xl">BitTech<br><span class="text-brand-600">Car Rental</span></p>
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-xs mt-3 bg-navy-50 text-navy-800 ring-1 ring-navy-100 hover:bg-navy-100">Booking now</a>
                </div>
                <div class="relative -mt-20 aspect-[5/4] w-full sm:-mt-24">
                    <div class="absolute top-0 right-0 h-full w-[60%] rounded-l-[999px] rounded-r-[2rem] bg-navy-800"></div>
                    <div class="absolute top-[8%] right-[6%] flex items-center gap-2 text-white">
                        <svg viewBox="0 0 24 24" class="size-6" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.2-1.36A9.9 9.9 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3.08.8.82-3-.2-.31a8.2 8.2 0 1 1 6.96 3.84Z"/></svg>
                        <span class="leading-tight">
                            <span class="block text-[10px] text-navy-200">WhatsApp</span>
                            <span class="block text-xs font-bold">{{ $phone }}</span>
                        </span>
                    </div>

                    <x-car-visual :image="$aboutImage" :vehicle="$featured->get(1) ?? $heroVehicle" category="sedan"
                                  class="absolute bottom-[6%] left-[-6%] w-[88%]" />

                    <span class="eyebrow-red absolute right-[22%] bottom-[2%]">Addis Ababa</span>
                </div>
            </div>

            {{-- Copy --}}
            <div data-reveal style="--reveal-delay: 120ms">
                <p class="eyebrow">About us</p>
                <h2 class="h-section mt-4">Rent Cars in Addis Ababa, With or Without a Driver</h2>
                <p class="mt-5 text-[15px] leading-relaxed text-ink-600">{{ setting('about') }}</p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-navy">Booking Now <x-heroicon-m-arrow-right class="size-4" /></a>
                    @if ($phone)
                        <a href="{{ tel_href($phone) }}" class="btn btn-outline"><x-heroicon-o-phone class="size-4" /> Telephone</a>
                    @endif
                </div>

                <dl class="mt-9 grid max-w-md grid-cols-3 gap-4">
                    <div>
                        <dd class="text-3xl font-extrabold text-navy-900">{{ $fleetCount }}+</dd>
                        <dt class="mt-1 text-xs text-ink-500">Rental vehicles</dt>
                    </div>
                    <div>
                        <dd class="text-3xl font-extrabold text-navy-900">{{ $services->count() }}</dd>
                        <dt class="mt-1 text-xs text-ink-500">Business sectors</dt>
                    </div>
                    <div>
                        <dd class="text-3xl font-extrabold text-navy-900">{{ Number::abbreviate((float) $lowestRate) }}</dd>
                        <dt class="mt-1 text-xs text-ink-500">ETB / day, from</dt>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- ================================================================ SERVICES BAND --}}
    <section class="relative bg-navy-band pt-0 pb-28 text-white sm:pb-36">
        <div class="container-x relative">
            <div class="relative -top-10 flex flex-col justify-between gap-3 rounded-2xl bg-white px-6 py-5 text-navy-900 shadow-lift sm:flex-row sm:items-center sm:px-8" data-reveal>
                <div>
                    <p class="text-[10px] font-bold tracking-[0.2em] text-brand-600 uppercase">Services</p>
                    <p class="mt-1 text-lg font-extrabold">BitTech Car Rental</p>
                </div>
                <p class="text-sm text-ink-500">Daily, weekly &amp; monthly car rental in Addis Ababa</p>
            </div>

            {{-- Copy sits right on desktop: the car photo overlaps the band on the left. --}}
            <div class="mx-auto max-w-2xl pt-4 text-center lg:mr-0 lg:ml-auto lg:max-w-md lg:pt-10 lg:text-left" data-reveal>
                <h2 class="text-3xl leading-tight font-extrabold sm:text-4xl">Affordable Car Rental<br class="hidden sm:block"> in Addis Ababa</h2>
                <div class="mt-6 flex justify-center gap-2 lg:justify-start">
                    @foreach (['Daily', 'Weekly', 'Monthly'] as $p)
                        <span class="rounded-full bg-white/10 px-4 py-1.5 text-xs font-semibold ring-1 ring-white/25">{{ $p }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <x-car-visual :vehicle="$featured->get(2)" category="suv"
                      class="absolute -bottom-24 left-[5%] z-10 w-[min(580px,82%)] sm:-bottom-32" />
    </section>

    {{-- ================================================================ RENTAL OPTIONS --}}
    <section class="section pt-36 sm:pt-44">
        <div class="container-x grid items-center gap-10 lg:grid-cols-[0.8fr_2fr]">
            <div data-reveal>
                <h2 class="h-section">Flexible Rental Options</h2>
                <p class="mt-2 text-xs font-bold tracking-[0.2em] text-brand-600 uppercase">BitTech Car Rental</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($plans as $i => $plan)
                    <div class="rounded-2xl bg-white p-6 shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1" data-reveal style="--reveal-delay: {{ $i * 100 }}ms">
                        <p class="text-3xl font-extrabold text-navy-100">{{ $plan['no'] }}</p>
                        <h3 class="mt-2 font-extrabold text-navy-900">{{ $plan['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $plan['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ FLEET --}}
    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="mx-auto max-w-xl text-center" data-reveal>
                <h2 class="h-section">Our Car Fleet</h2>
                <p class="mt-3 text-ink-500">Comfortable and reliable vehicles for every journey in and around Addis Ababa.</p>
            </div>

            <div class="mt-6 flex justify-center gap-2 overflow-x-auto pb-1 no-scrollbar" data-reveal>
                @foreach ($categories as $cat)
                    <a href="{{ route('vehicles.index', ['category' => $cat->slug]) }}" wire:navigate
                       class="chip shrink-0 bg-white px-4 py-2 text-sm text-navy-800 ring-1 ring-navy-100 transition hover:text-brand-600 hover:ring-brand-200">
                        {{ $cat->name }} <span class="text-ink-400">{{ $cat->vehicles_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $i => $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms" />
                @endforeach
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-navy btn-lg">View all vehicles <x-heroicon-m-arrow-right class="size-5" /></a>
            </div>
        </div>
    </section>

    {{-- ================================================================ OTHER BUSINESS SECTORS --}}
    <section class="section">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-3xl bg-navy-900 px-7 py-10 text-white shadow-lift sm:px-10 sm:py-14" data-reveal>
                <img src="{{ asset('images/sections/hero-backdrop.jpg') }}" alt="" loading="lazy" decoding="async"
                     class="absolute inset-0 size-full object-cover object-[center_60%]">
                <div class="absolute inset-0 bg-gradient-to-r from-navy-950/95 via-navy-950/75 to-navy-950/20"></div>
                <div class="relative max-w-md">
                    <p class="text-[11px] font-bold tracking-[0.25em] text-brand-400 uppercase">Beyond car rental</p>
                    <p class="mt-2 text-2xl font-extrabold sm:text-3xl">More from {{ setting('company_name') }}</p>
                    <p class="mt-2 text-sm text-white/70">Import, industry and investment: explore our other business sectors.</p>
                </div>
            </div>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $i => $service)
                    @php($cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER))
                    <a href="{{ route('services') }}#{{ $service->slug }}" wire:navigate data-reveal style="--reveal-delay: {{ $i * 90 }}ms"
                       class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1 hover:ring-brand-200">
                        <div class="relative aspect-[16/10] overflow-hidden bg-navy-50">
                            @if ($cover)
                                <img src="{{ $cover->getUrl('card') }}" alt="{{ $service->title }}" width="800" height="500" loading="lazy" decoding="async"
                                     class="size-full object-cover transition duration-700 group-hover:scale-105">
                            @endif
                            <span class="absolute bottom-0 left-5 flex size-11 translate-y-1/2 items-center justify-center rounded-xl bg-brand-600 text-white shadow-glow ring-4 ring-white">
                                <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-5" />
                            </span>
                        </div>
                        <div class="flex flex-1 flex-col p-6 pt-9">
                            <h3 class="font-extrabold text-navy-900">{{ $service->title }}</h3>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-ink-500">{{ $service->summary }}</p>
                            <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-bold text-brand-600">
                                Learn more <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ RELIABLE CARS --}}
    <section class="pb-16 sm:pb-20">
        <div class="container-x grid items-center gap-10 lg:grid-cols-[1fr_1.4fr_1fr]">
            <h2 class="text-4xl leading-[1.05] font-extrabold text-navy-900 sm:text-5xl" data-reveal>Reliable<br>Cars &amp;<br><span class="text-brand-600">Drivers</span></h2>
            <x-car-visual :vehicle="$featured->get(3)" category="pickup" class="mx-auto w-full max-w-lg" data-reveal />
            <p class="text-sm leading-relaxed text-ink-500 lg:text-right" data-reveal>
                Affordable car rental in Addis Ababa, with professional local drivers available for every booking.
            </p>
        </div>
    </section>

    {{-- ================================================================ TRIPS --}}
    <section id="trips" class="section scroll-mt-20 pt-4 sm:pt-6">
        <div class="container-x">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end" data-reveal>
                <div>
                    <p class="eyebrow">Where to?</p>
                    <h2 class="h-section mt-4">A Car for Every Trip</h2>
                    <p class="mt-3 max-w-xl text-ink-500">From airport runs to weekends at the lakes: tell us where you're going and we'll suggest the right vehicle.</p>
                </div>
                @if ($wa)
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-outline shrink-0">Ask for advice</a>
                @endif
            </div>

            {{-- One large card + four small ones: fills a 4 × 2 grid on desktop. --}}
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($trips as $i => $trip)
                    <article @class([
                        'group relative flex min-h-64 flex-col justify-end overflow-hidden rounded-3xl bg-navy-900 text-white shadow-card',
                        'sm:col-span-2 lg:row-span-2 lg:min-h-[32rem]' => $i === 0,
                    ]) data-reveal style="--reveal-delay: {{ $i * 80 }}ms">
                        <img src="{{ asset('images/journey/'.$trip['img'].'.jpg') }}" alt="{{ $trip['place'] }}" loading="lazy" decoding="async"
                             class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-950/95 via-navy-950/40 to-transparent"></div>

                        <span class="absolute top-5 left-5 inline-flex items-center gap-1.5 rounded-full bg-navy-950/40 px-3 py-1 text-[11px] font-semibold ring-1 ring-white/25 backdrop-blur-md">
                            <x-heroicon-s-map-pin class="size-3.5 text-brand-400" />{{ $trip['place'] }}
                        </span>

                        <div @class(['relative p-6', 'lg:p-8' => $i === 0])>
                            <h3 @class(['font-extrabold', 'text-2xl sm:text-3xl' => $i === 0, 'text-lg' => $i > 0])>{{ $trip['title'] }}</h3>
                            <p @class(['mt-1.5 leading-relaxed text-white/80', 'max-w-sm text-[15px]' => $i === 0, 'text-sm' => $i > 0])>{{ $trip['text'] }}</p>
                            <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white/90">
                                <x-heroicon-o-truck class="size-4 text-brand-400" /> Suggested: {{ $trip['car'] }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ WHY CHOOSE --}}
    <section class="relative overflow-hidden bg-navy-band py-16 text-white sm:py-20 lg:py-24">
        <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-50"></div>
        <div class="container-x relative">
            <div class="text-center" data-reveal>
                <span class="eyebrow-red">Why choose us</span>
                <h2 class="mt-4 text-3xl font-extrabold sm:text-4xl">Why Choose BitTech Rental?</h2>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($reasons as $i => $reason)
                    <div class="rounded-2xl bg-white/[0.06] p-6 ring-1 ring-white/10 transition hover:bg-white/[0.1]" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 text-white shadow-glow">
                            <x-dynamic-component :component="$reason['icon']" class="size-5" />
                        </span>
                        <h3 class="mt-5 font-extrabold">{{ $reason['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-navy-200">{{ $reason['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ GALLERY (only with real photos) --}}
    @if ($gallery->count() >= 4)
        <section class="section">
            <div class="container-x">
                <h2 class="text-center text-3xl font-extrabold text-brand-600 sm:text-4xl" data-reveal>Our Gallery</h2>
                <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($gallery->take(8) as $i => $photo)
                        <img src="{{ $photo->getUrl('card') }}" alt="BitTech fleet photo {{ $i + 1 }}" width="800" height="533" loading="lazy" decoding="async"
                             class="aspect-[4/3] w-full rounded-2xl object-cover shadow-card transition duration-500 hover:scale-[1.02]" data-reveal style="--reveal-delay: {{ ($i % 4) * 80 }}ms">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================================================================ TESTIMONIALS (only real ones, from the admin) --}}
    @if ($testimonials)
        <section class="section bg-navy-50/60">
            <div class="container-x">
                <div class="text-center" data-reveal>
                    <span class="eyebrow-red">Testimonial</span>
                    <h2 class="mt-4 text-3xl font-extrabold text-brand-600 sm:text-4xl">What Our Customers Say</h2>
                </div>
                <div class="mt-12 grid gap-5 md:grid-cols-3">
                    @foreach (array_slice($testimonials, 0, 9) as $i => $t)
                        <figure class="flex flex-col rounded-2xl bg-white p-6 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms">
                            <div class="flex gap-0.5 text-gold-400" aria-label="{{ (int) ($t['rating'] ?? 5) }} out of 5 stars">
                                @for ($s = 0; $s < (int) ($t['rating'] ?? 5); $s++)
                                    <x-heroicon-s-star class="size-4" />
                                @endfor
                            </div>
                            <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-ink-600">“{{ $t['quote'] }}”</blockquote>
                            <figcaption class="mt-5">
                                <p class="text-sm font-extrabold text-navy-900">{{ $t['name'] }}</p>
                                @if (! empty($t['origin']))<p class="text-xs text-ink-500">{{ $t['origin'] }}</p>@endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================================================================ YOUR RIDE --}}
    <section id="your-ride" class="section scroll-mt-20">
        <div class="container-x grid items-center gap-12 lg:grid-cols-2">
            <div data-reveal>
                <p class="eyebrow">Booking now</p>
                <h2 class="mt-4 text-4xl leading-tight font-extrabold text-navy-900 sm:text-5xl">Your Ride,<br>Your Addis Journey</h2>
                <p class="mt-5 max-w-md text-[15px] leading-relaxed text-ink-600">
                    Choose your car, pick your dates and send your request. Our team confirms it with you quickly by phone or SMS.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-navy">Booking Now <x-heroicon-m-arrow-right class="size-4" /></a>
                    @if ($phone)
                        <a href="{{ tel_href($phone) }}" class="btn btn-outline"><x-heroicon-o-phone class="size-4" /> Telephone</a>
                    @endif
                </div>
            </div>
            <div class="relative mx-auto w-full max-w-xl" data-reveal>
                <img src="{{ asset('images/sections/corolla-interior.jpg') }}" alt="Inside a clean BitTech rental car" width="1400" height="933" loading="lazy" decoding="async"
                     class="aspect-[4/3] w-full rounded-[2rem] object-cover shadow-lift">
                <div class="absolute -bottom-6 -left-4 grid gap-1 rounded-2xl bg-white px-5 py-4 shadow-lift ring-1 ring-navy-100 sm:-left-8">
                    @foreach (['Cleaned before every rental', 'Serviced on schedule', 'Driver available on request'] as $point)
                        <p class="flex items-center gap-2 text-sm font-semibold text-navy-900"><x-heroicon-s-check-circle class="size-4 text-brand-600" />{{ $point }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ FAQ --}}
    <section class="section bg-navy-50/60">
        <div class="container-x grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4" data-reveal>
                <p class="eyebrow">FAQ</p>
                <h2 class="h-section mt-4">Good to know</h2>
                <p class="mt-4 text-ink-600">Can't find your answer? Call or WhatsApp us and we'll help.</p>
            </div>
            <div class="divide-y divide-navy-100 overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-navy-100 lg:col-span-8" x-data="{ open: 0 }" data-reveal>
                @foreach ($faqs as $i => $faq)
                    <div>
                        <button type="button" class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="(open === {{ $i }}).toString()">
                            <span class="font-bold text-navy-900">{{ $faq['q'] }}</span>
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-navy-50 text-navy-800 transition" :class="open === {{ $i }} && 'rotate-45 !bg-brand-600 !text-white'">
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

    {{-- ================================================================ BOTTOM BANNER --}}
    <section class="relative overflow-hidden bg-hero py-16 text-white sm:py-20">
        <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-40"></div>
        <div class="container-x relative grid items-center gap-10 lg:grid-cols-2">
            <div class="text-center lg:text-left" data-reveal>
                <p class="font-script text-5xl font-bold text-white sm:text-6xl">BitTech Rental</p>
                <p class="mt-2 text-white/85">Your ride, your Addis Ababa adventure.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                    <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-lg bg-white text-brand-700 hover:-translate-y-0.5 hover:bg-brand-50">Book Now</a>
                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp us</a>
                    @endif
                </div>
            </div>
            <x-car-visual :image="$heroImage" :vehicle="$heroVehicle" pair class="mx-auto w-full max-w-lg" data-reveal />
        </div>
    </section>
</x-layouts.app>
