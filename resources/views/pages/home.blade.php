@php
    $heroImage = setting_image('hero_image');
    $social = array_filter((array) setting('social', []));
    $testimonials = array_values(array_filter((array) setting('testimonials', []), fn ($t) => filled($t['quote'] ?? null)));
    $phone = setting('phone');
    $email = setting('email');
    $wa = whatsapp_url('Hello BitTech, I would like to know more about your services.');

    // Hero settings from Website → Appearance (already whitelisted by Theme::sanitize()).
    $theme = \App\Support\Theme\Theme::current();
    $heroMinHeight = \App\Support\Theme\Theme::heroMinHeight($theme);
    // The header floats over photo heroes: their content starts below it.
    $heroUnderHeader = \App\Support\Theme\Theme::headerOverHero($theme);
    $heroCenter = $theme['heroAlign'] === 'center';
    $heroAnim = $theme['heroMotion'] ? 'animate-fade-up' : '';
    $heroChips = ['Industry plant', 'Investment consultancy', 'Import & logistics', 'Car rent & sales'];
    // Classic has no room for the vehicle search; the other layouts can carry it inside the hero.
    $heroHasSearch = $theme['heroSearch'] && $theme['heroStyle'] !== 'classic';

    $plans = [
        ['icon' => 'heroicon-o-calendar-days', 'title' => 'Daily, weekly & monthly', 'text' => 'Longer rentals get a lower daily rate automatically.', 'href' => route('rates')],
        ['icon' => 'heroicon-o-user-circle', 'title' => 'With a professional driver', 'text' => 'Chauffeured travel and Bole airport transfers.', 'href' => route('chauffeur')],
        ['icon' => 'heroicon-o-building-office-2', 'title' => 'Corporate & fleet leasing', 'text' => 'Long-term contracts with scheduled maintenance.', 'href' => route('corporate')],
        ['icon' => 'heroicon-o-tag', 'title' => 'Vehicles for sale', 'text' => 'Imported commercial and passenger vehicles.', 'href' => route('vehicles.index', ['listing' => 'sale'])],
    ];
@endphp

<x-layouts.app :description="setting('hero_subtitle')">
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => setting('company_name'),
                'description' => setting('about'),
                'url' => route('home'),
                'telephone' => setting('phone'),
                'email' => setting('email'),
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'Addis Ababa', 'addressCountry' => 'ET'],
                'knowsAbout' => $services->pluck('title')->all(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    {{-- ================================================================ HERO (layout chosen in Website → Appearance) --}}
    @include('partials.hero.'.$theme['heroStyle'])
    @if ($theme['heroFigures'])
        @include('partials.hero.figures')
    @endif

    {{-- ================================================================ ABOUT THE COMPANY --}}
    <section id="about" class="section scroll-mt-20">
        <div class="container-x grid grid-cols-1 items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div class="relative" data-reveal>
                @php($aboutImage = setting_image('about_image'))
                <img style="{{ $aboutImage ? '' : photo_preview('industrial-plant-site.jpg') }}" src="{{ $aboutImage ?: asset('images/sections/industrial-plant-site.jpg') }}" @unless ($aboutImage) srcset="{{ photo_srcset('images/sections/industrial-plant-site.jpg') }}" sizes="(min-width: 1024px) 600px, (max-width: 640px) 65vw, 100vw" @endunless alt="Industrial plant" width="1024" height="683" loading="lazy" decoding="async"
                     class="aspect-[4/3] w-full rounded-[2rem] object-cover shadow-lift">
                <div class="absolute -bottom-5 left-5 rounded-2xl bg-white px-5 py-3.5 shadow-lift ring-1 ring-navy-100">
                    <p class="text-[11px] font-semibold tracking-wide text-ink-500 uppercase">{{ \App\Support\CompanyProfile::ENTITY }}</p>
                    <p class="text-sm font-extrabold text-navy-900">Reg. No. {{ setting('registration_no') }}</p>
                </div>
            </div>

            <div data-reveal style="--reveal-delay: 120ms">
                <p class="eyebrow">Who we are</p>
                <h2 class="h-section mt-4 text-balance">A multi-sector company built for East Africa</h2>
                <p class="mt-5 text-[15px] leading-relaxed text-ink-600">{{ setting('about') }}</p>

                <ul class="mt-7 grid gap-4">
                    @foreach (\App\Support\CompanyProfile::VALUES as $value)
                        <li class="flex gap-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-dynamic-component :component="$value['icon']" class="size-5" /></span>
                            <span>
                                <span class="block font-extrabold text-navy-900">{{ $value['title'] }}</span>
                                <span class="block text-sm text-ink-500">{{ $value['text'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <a href="{{ route('about') }}" wire:navigate.hover class="btn btn-navy mt-8">About the company <x-heroicon-m-arrow-right class="size-4" /></a>
            </div>
        </div>
    </section>

    {{-- ================================================================ SECTOR EXPLORER: pick a sector, see what it covers --}}
    @if ($services->isNotEmpty())
        <section id="services" class="section scroll-mt-20 bg-navy-50/60" x-data="{ sector: 0 }">
            <div class="container-x">
                <div class="mx-auto max-w-2xl text-center" data-reveal>
                    <p class="eyebrow">Our services</p>
                    <h2 class="h-section mt-4">{{ $services->count() }} business sectors, one partner</h2>
                    <p class="mt-3 text-ink-500">Choose a sector to see what we can do for you.</p>
                </div>

                <div class="mt-10 grid grid-cols-2 gap-2.5 lg:grid-cols-4 lg:gap-4" role="tablist" aria-label="Business sectors" data-reveal>
                    @foreach ($services as $i => $service)
                        <button type="button" role="tab" id="tab-{{ $service->slug }}" aria-controls="panel-{{ $service->slug }}"
                                @click="sector = {{ $i }}" :aria-selected="(sector === {{ $i }}).toString()"
                                class="flex flex-col items-start gap-2.5 rounded-2xl p-3.5 text-left ring-1 transition sm:flex-row sm:items-center sm:p-4"
                                :class="sector === {{ $i }} ? 'bg-navy-900 text-white ring-navy-900 shadow-lift' : 'bg-white text-navy-900 ring-navy-100 hover:ring-brand-300'">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl" :class="sector === {{ $i }} ? 'bg-brand-600 text-on-brand' : 'bg-brand-50 text-brand-600'">
                                <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-5" />
                            </span>
                            <span class="text-[13px] leading-snug font-extrabold sm:text-sm">{{ $service->title }}</span>
                        </button>
                    @endforeach
                </div>

                @foreach ($services as $i => $service)
                    @php($cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER))
                    <article id="panel-{{ $service->slug }}" role="tabpanel" aria-labelledby="tab-{{ $service->slug }}"
                             x-show="sector === {{ $i }}" @if ($i > 0) x-cloak @endif
                             x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-y-2"
                             class="mt-5 grid overflow-hidden rounded-[2rem] bg-white shadow-card ring-1 ring-navy-100 lg:grid-cols-2">
                        <div class="relative min-h-56 bg-navy-100 sm:min-h-72 lg:min-h-[26rem]">
                            @if ($cover)
                                <img style="{{ photo_preview($cover->file_name) }}" src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('card') }} 800w, {{ $cover->getUrl('large') }} 1600w" sizes="(min-width: 1024px) 640px, 65vw" alt="{{ $service->title }}" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                            @endif
                        </div>
                        <div class="p-6 sm:p-10">
                            <h3 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $service->title }}</h3>
                            <p class="mt-3 leading-relaxed text-ink-600">{{ $service->summary }}</p>
                            <ul class="mt-6 grid gap-2.5">
                                @foreach ((array) $service->highlights as $point)
                                    <li class="flex items-start gap-3 text-sm font-semibold text-ink-800"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-600" />{{ $point }}</li>
                                @endforeach
                            </ul>
                            <div class="mt-8 flex flex-wrap gap-3">
                                <a href="{{ route('services.show', $service) }}" wire:navigate.hover class="btn btn-navy">Explore this sector <x-heroicon-m-arrow-right class="size-4" /></a>
                                <a href="{{ route('contact', ['service' => $service->slug]) }}" wire:navigate.hover class="btn btn-outline">Send an enquiry</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================================================================ CAR RENTAL 1: search and featured vehicles --}}
    <section id="car-rental" class="section scroll-mt-20">
        <div class="container-x">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end" data-reveal>
                <div>
                    <p class="eyebrow">Car rent & vehicle sales</p>
                    <h2 class="h-section mt-4">Need a vehicle?</h2>
                    <p class="mt-3 max-w-xl text-ink-500">Rent by the day or for a whole project, from {{ etb($lowestRate) }} a day.</p>
                </div>
                <a href="{{ route('vehicles.index') }}" wire:navigate.hover class="btn btn-outline shrink-0">View all {{ $fleetCount }} vehicles <x-heroicon-m-arrow-right class="size-4" /></a>
            </div>

            @unless ($heroHasSearch)
                <div class="mt-8" data-reveal>
                    @include('partials.hero.search', ['variant' => 'light'])
                </div>
            @endunless

            <div class="mt-8 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:pb-0 lg:grid-cols-3">
                @foreach ($featured as $i => $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" class="max-sm:w-[84vw] max-sm:shrink-0 max-sm:snap-center" data-reveal style="--reveal-delay: {{ $i * 100 }}ms" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ CAR RENTAL 2: ways to get a vehicle --}}
    <section class="bg-navy-band py-14 text-white sm:py-20">
        <div class="container-x grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($plans as $i => $plan)
                <a href="{{ $plan['href'] }}" wire:navigate.hover class="group rounded-3xl bg-white/[0.06] p-6 ring-1 ring-white/10 transition hover:bg-white/[0.12]" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 text-on-brand shadow-glow"><x-dynamic-component :component="$plan['icon']" class="size-5" /></span>
                    <h3 class="mt-5 font-extrabold">{{ $plan['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-navy-200">{{ $plan['text'] }}</p>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold">See details <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" /></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ================================================================ WHO WE SERVE --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Who we serve</p>
                <h2 class="h-section mt-4">Solutions for every kind of client</h2>
            </div>
            <x-client-segments class="mt-12" />
        </div>
    </section>

    {{-- ================================================================ WHY BITTECH & HOW WE WORK --}}
    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Why Bittech</p>
                <h2 class="h-section mt-4">From first meeting to long-term support</h2>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-3">
                @foreach (\App\Support\CompanyProfile::ADVANTAGES as $i => $advantage)
                    <div class="text-center" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-navy-800 text-white"><x-dynamic-component :component="$advantage['icon']" class="size-6" /></span>
                        <h3 class="mt-4 text-lg font-extrabold text-navy-900">{{ $advantage['title'] }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-ink-500">{{ $advantage['text'] }}</p>
                    </div>
                @endforeach
            </div>

            <x-method-steps class="mt-12" />
        </div>
    </section>

    {{-- ================================================================ TESTIMONIALS (only real ones, from the admin) --}}
    @if ($testimonials)
        <section class="section">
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

    {{-- ================================================================ CONTACT --}}
    <section class="section">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-[2rem] bg-navy-950 text-white shadow-lift" data-reveal>
                <x-photo path="images/journey/addis-skyline.jpg" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover opacity-50" />
                <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/40"></div>
                <div class="relative grid grid-cols-1 gap-8 px-7 py-12 sm:px-12 sm:py-16 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <h2 class="text-3xl font-extrabold text-balance sm:text-4xl">Tell us about your project</h2>
                        <p class="mt-4 max-w-lg text-white/75">Industrial equipment, an investment, a shipment or a fleet: send us the details and we'll get back to you.</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="{{ route('contact') }}" wire:navigate.hover class="btn btn-primary btn-lg">Contact us</a>
                            @if ($wa)
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp us</a>
                            @endif
                        </div>
                    </div>
                    <ul class="space-y-4 rounded-3xl bg-white/[0.07] p-6 text-sm ring-1 ring-white/15 backdrop-blur-md">
                        <li class="flex gap-3"><x-heroicon-o-map-pin class="size-5 shrink-0 text-brand-400" />{{ setting('address') }}</li>
                        @if ($phone)
                            <li><a href="{{ tel_href($phone) }}" class="flex gap-3 hover:text-brand-200"><x-heroicon-o-phone class="size-5 shrink-0 text-brand-400" />{{ $phone }}</a></li>
                        @endif
                        @if ($email)
                            <li><a href="mailto:{{ $email }}" class="flex gap-3 break-all hover:text-brand-200"><x-heroicon-o-envelope class="size-5 shrink-0 text-brand-400" />{{ $email }}</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
