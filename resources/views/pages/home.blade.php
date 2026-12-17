@php
    use Illuminate\Support\Number;

    $heroImage = setting_image('hero_image');
    $aboutImage = setting_image('about_image');
    $social = array_filter((array) setting('social', []));
    $testimonials = array_values(array_filter((array) setting('testimonials', []), fn ($t) => filled($t['quote'] ?? null)));
    $phone = setting('phone');
    $wa = whatsapp_url('Hello BitTech, I would like to rent a car.');

    // Hero settings from Website → Appearance (already whitelisted by Theme::sanitize()).
    $theme = \App\Support\Theme\Theme::current();
    $heroMinHeight = \App\Support\Theme\Theme::heroMinHeight($theme);
    // The header floats over photo heroes: their content starts below it.
    $heroUnderHeader = \App\Support\Theme\Theme::headerOverHero($theme);
    $heroCenter = $theme['heroAlign'] === 'center';
    $heroAnim = $theme['heroMotion'] ? 'animate-fade-up' : '';
    $heroChips = ['Self-drive', 'With driver', 'Weekly & monthly rates', 'Vehicles for sale'];
    // Classic keeps its search below the banner; the other layouts can carry it inside the hero.
    $heroHasSearch = $theme['heroSearch'] && $theme['heroStyle'] !== 'classic';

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

    {{-- ================================================================ HERO (layout chosen in Website → Appearance) --}}
    @include('partials.hero.'.$theme['heroStyle'])
    @if ($theme['heroFigures'])
        @include('partials.hero.figures')
    @endif

    {{-- ================================================================ WELCOME + QUICK LINKS --}}
    <section class="relative bg-white pt-8 sm:pt-10 lg:pt-0">
        <div class="container-x">
            <p class="-mt-4 mb-6 hidden text-right text-xs font-medium text-ink-500 lg:block">
                <x-heroicon-s-map-pin class="mr-1 inline size-3.5 text-brand-600" />{{ setting('address') }}
            </p>

            <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-[1fr_auto]">
                <div data-reveal>
                    <h2 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">Welcome to <span class="text-brand-600">BitTech</span></h2>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-500">
                        <span class="inline-flex items-center gap-1.5"><x-heroicon-o-globe-alt class="size-4 text-brand-600" />{{ str(config('app.url'))->after('://') }}</span>
                        @if ($phone)
                            <a href="{{ tel_href($phone) }}" class="inline-flex items-center gap-1.5 hover:text-brand-600"><x-heroicon-o-phone class="size-4 text-brand-600" />{{ $phone }}</a>
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
                    @foreach ([
                        ['icon' => 'heroicon-o-key', 'label' => 'Rental Car', 'sub' => 'Self-drive', 'href' => route('vehicles.index')],
                        ['icon' => 'heroicon-o-user-circle', 'label' => 'With Driver', 'sub' => 'Chauffeured', 'href' => route('vehicles.index')],
                        ['icon' => 'heroicon-o-tag', 'label' => 'Cars for Sale', 'sub' => 'Buy a car', 'href' => route('vehicles.index', ['listing' => 'sale'])],
                    ] as $i => $q)
                        <a href="{{ $q['href'] }}" wire:navigate data-reveal style="--reveal-delay: {{ $i * 90 }}ms"
                           class="group flex w-full flex-col items-center justify-center rounded-2xl bg-white px-2.5 py-4 text-center shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1 hover:ring-brand-200 active:scale-[0.97] sm:w-36 sm:px-3 sm:py-5">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white sm:size-11">
                                <x-dynamic-component :component="$q['icon']" class="size-5 transition group-hover:scale-110 sm:size-6" />
                            </span>
                            <span class="mt-2.5 text-xs font-bold text-navy-900 sm:text-[13px]">{{ $q['label'] }}</span>
                            <span class="text-[10.5px] text-ink-500 sm:text-[11px]">{{ $q['sub'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Quick availability search (skipped when the hero already shows one) --}}
            @unless ($heroHasSearch)
            <form action="{{ route('vehicles.index') }}" method="get" data-trip-dates data-reveal
                  class="mt-8 grid grid-cols-2 gap-1.5 rounded-3xl bg-navy-800 p-2 text-white shadow-lift sm:mt-10 sm:gap-2 sm:p-2.5 lg:grid-cols-[1fr_1fr_1fr_auto]">
                <div class="rounded-2xl px-3.5 py-2.5 transition hover:bg-white/5 sm:px-4">
                    <label for="s-from" class="block text-[10.5px] font-bold tracking-wider text-navy-200 uppercase sm:text-[11px]">Pickup</label>
                    <input id="s-from" name="from" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDay()->toDateString() }}"
                           class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-semibold text-white [color-scheme:dark] focus:ring-0 focus:outline-none sm:text-base">
                </div>
                <div class="rounded-2xl border-l border-white/10 px-3.5 py-2.5 transition hover:bg-white/5 sm:px-4">
                    <label for="s-to" class="block text-[10.5px] font-bold tracking-wider text-navy-200 uppercase sm:text-[11px]">Return</label>
                    <input id="s-to" name="to" type="date" min="{{ today()->addDay()->toDateString() }}" value="{{ today()->addDays(4)->toDateString() }}"
                           class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-semibold text-white [color-scheme:dark] focus:ring-0 focus:outline-none sm:text-base">
                </div>
                <div class="col-span-2 rounded-2xl border-t border-white/10 px-3.5 py-2.5 transition hover:bg-white/5 sm:px-4 lg:col-span-1 lg:border-t-0 lg:border-l">
                    <label for="s-cat" class="block text-[10.5px] font-bold tracking-wider text-navy-200 uppercase sm:text-[11px]">Vehicle type</label>
                    <select id="s-cat" name="category" class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-semibold text-white focus:ring-0 focus:outline-none sm:text-base">
                        <option value="" class="text-ink-900">Any type</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}" class="text-ink-900">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-lg col-span-2 lg:col-span-1">
                    <x-heroicon-o-magnifying-glass class="size-5" /> Find available cars
                </button>
            </form>
            @endunless
        </div>
    </section>

    {{-- ================================================================ ABOUT --}}
    <section id="about" class="section scroll-mt-20">
        <div class="container-x grid grid-cols-1 items-center gap-14 lg:grid-cols-2 lg:gap-16">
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
                                  class="absolute bottom-[6%] left-0 w-[86%] sm:left-[-6%] sm:w-[88%]" />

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
                    <a href="{{ route('about') }}" wire:navigate class="btn btn-outline">Our story</a>
                </div>

                <dl class="mt-8 grid max-w-md grid-cols-3 gap-2.5 sm:mt-9 sm:gap-4">
                    <div class="rounded-2xl bg-navy-50/70 p-3 text-center ring-1 ring-navy-100 sm:rounded-none sm:bg-transparent sm:p-0 sm:text-left sm:ring-0">
                        <dd class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $fleetCount }}+</dd>
                        <dt class="mt-1 text-[11px] text-ink-500 sm:text-xs">Rental vehicles</dt>
                    </div>
                    <div class="rounded-2xl bg-navy-50/70 p-3 text-center ring-1 ring-navy-100 sm:rounded-none sm:bg-transparent sm:p-0 sm:text-left sm:ring-0">
                        <dd class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $services->count() }}</dd>
                        <dt class="mt-1 text-[11px] text-ink-500 sm:text-xs">Business sectors</dt>
                    </div>
                    <div class="rounded-2xl bg-navy-50/70 p-3 text-center ring-1 ring-navy-100 sm:rounded-none sm:bg-transparent sm:p-0 sm:text-left sm:ring-0">
                        <dd class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ Number::abbreviate((float) $lowestRate) }}</dd>
                        <dt class="mt-1 text-[11px] text-ink-500 sm:text-xs">ETB / day, from</dt>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- ================================================================ SERVICES BAND --}}
    <section class="relative bg-navy-band pt-0 text-white lg:pb-36">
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
        {{-- Below desktop the car sits under the copy (never over it) and hangs into the next section. --}}
        <x-car-visual :vehicle="$featured->get(2)" category="suv"
                      class="relative z-10 mx-auto mt-8 -mb-16 w-[min(580px,86%)] sm:mt-10 sm:-mb-32 lg:absolute lg:-bottom-32 lg:left-[5%] lg:m-0 lg:w-[min(580px,46%)]" />
    </section>

    {{-- ================================================================ RENTAL OPTIONS --}}
    <section class="section pt-24 sm:pt-40 lg:pt-44">
        <div class="container-x grid grid-cols-1 items-center gap-8 lg:grid-cols-[0.8fr_2fr] lg:gap-10">
            <div data-reveal>
                <h2 class="h-section">Flexible Rental Options</h2>
                <p class="mt-2 text-xs font-bold tracking-[0.2em] text-brand-600 uppercase">BitTech Car Rental</p>
            </div>
            <div class="relative flex snap-x snap-mandatory gap-3.5 overflow-x-auto pb-2 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:overflow-visible sm:pb-0">
                @foreach ($plans as $i => $plan)
                    <div class="w-[76vw] shrink-0 snap-start rounded-2xl bg-white p-5 shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1 sm:w-auto sm:p-6" data-reveal style="--reveal-delay: {{ $i * 100 }}ms">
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

            <div class="relative mt-6 flex gap-2 overflow-x-auto pb-1 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:flex-wrap sm:justify-center sm:overflow-visible" data-reveal>
                @foreach ($categories as $cat)
                    <a href="{{ route('vehicles.index', ['category' => $cat->slug]) }}" wire:navigate
                       class="chip shrink-0 bg-white px-4 py-2 text-sm text-navy-800 ring-1 ring-navy-100 transition hover:text-brand-600 hover:ring-brand-200 active:scale-95">
                        {{ $cat->name }} <span class="text-ink-400">{{ $cat->vehicles_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-8 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:mt-10 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:pb-0 lg:grid-cols-3">
                @foreach ($featured as $i => $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" class="max-sm:w-[84vw] max-sm:shrink-0 max-sm:snap-center" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms" />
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

            <div class="mt-8 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:pb-0 lg:grid-cols-4">
                @foreach ($services as $i => $service)
                    @php($cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER))
                    <a href="{{ route('services') }}#{{ $service->slug }}" wire:navigate data-reveal style="--reveal-delay: {{ $i * 90 }}ms"
                       class="group flex w-[78vw] shrink-0 snap-start flex-col overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-navy-100 transition hover:-translate-y-1 hover:ring-brand-200 active:scale-[0.98] sm:w-auto">
                        {{-- The badge sits outside the photo's clipping box, so it can overlap the card body whole. --}}
                        <div class="relative">
                            <div class="aspect-[16/10] overflow-hidden bg-navy-50">
                                @if ($cover)
                                    <img src="{{ $cover->getUrl('card') }}" alt="{{ $service->title }}" width="800" height="500" loading="lazy" decoding="async"
                                         class="size-full object-cover transition duration-700 group-hover:scale-105">
                                @endif
                            </div>
                            <span class="absolute bottom-0 left-5 z-10 flex size-12 translate-y-1/2 items-center justify-center rounded-xl bg-brand-600 text-white shadow-glow ring-4 ring-white">
                                <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-6" />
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
        <div class="container-x grid grid-cols-1 items-center gap-10 lg:grid-cols-[1fr_1.4fr_1fr]">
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

            {{-- One large card + four small ones: fills a 4 × 2 grid on desktop, horizontal swipe cards on mobile. --}}
            <div class="mt-8 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:mt-10 sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible sm:pb-0 lg:grid-cols-4">
                @foreach ($trips as $i => $trip)
                    <article @class([
                        'group relative flex min-h-68 w-[80vw] shrink-0 snap-start flex-col justify-end overflow-hidden rounded-3xl bg-navy-900 text-white shadow-card sm:min-h-64 sm:w-auto',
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
            <div class="mt-10 grid grid-cols-2 gap-3 sm:mt-12 sm:gap-5 lg:grid-cols-3">
                @foreach ($reasons as $i => $reason)
                    <div class="rounded-2xl bg-white/[0.06] p-4 ring-1 ring-white/10 transition hover:bg-white/[0.1] sm:p-6" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-glow sm:size-11">
                            <x-dynamic-component :component="$reason['icon']" class="size-5" />
                        </span>
                        <h3 class="mt-4 text-sm font-extrabold sm:mt-5 sm:text-base">{{ $reason['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-navy-200 sm:mt-2 sm:text-sm">{{ $reason['text'] }}</p>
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
                <div class="mt-10 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:mt-12 md:grid md:grid-cols-3 md:gap-5 md:overflow-visible md:pb-0">
                    @foreach (array_slice($testimonials, 0, 9) as $i => $t)
                        <figure class="flex w-[84vw] shrink-0 snap-center flex-col rounded-2xl bg-white p-5 shadow-card ring-1 ring-navy-100 sm:p-6 md:w-auto" data-reveal style="--reveal-delay: {{ ($i % 3) * 100 }}ms">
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
        <div class="container-x grid grid-cols-1 items-center gap-12 lg:grid-cols-2">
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
                <div class="absolute inset-x-3 -bottom-5 grid gap-1 rounded-2xl bg-white px-4 py-3.5 shadow-lift ring-1 ring-navy-100 sm:inset-x-auto sm:-bottom-6 sm:-left-8 sm:px-5 sm:py-4">
                    @foreach (['Cleaned before every rental', 'Serviced on schedule', 'Driver available on request'] as $point)
                        <p class="flex items-center gap-2 text-sm font-semibold text-navy-900"><x-heroicon-s-check-circle class="size-4 text-brand-600" />{{ $point }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ FAQ --}}
    <section class="section bg-navy-50/60">
        <div class="container-x grid grid-cols-1 gap-12 lg:grid-cols-12">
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
        <div class="container-x relative grid grid-cols-1 items-center gap-10 lg:grid-cols-2">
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
