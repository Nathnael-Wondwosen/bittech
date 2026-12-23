@php
    use Illuminate\Support\Number;

    $company = setting('company_name', 'Bittech General Trading P.L.C.');
    $phone = setting('phone');
    $wa = whatsapp_url('Hello BitTech, I would like to know more about your services.');
    $hours = array_filter((array) setting('opening_hours', []), fn ($h) => filled($h['days'] ?? null));
    $lat = setting('map_latitude');
    $lng = setting('map_longitude');
    $mapUrl = $lat && $lng
        ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($lat.','.$lng)
        : 'https://www.google.com/maps/search/?api=1&query='.urlencode((string) setting('address'));

    $values = \App\Support\CompanyProfile::VALUES;
@endphp

<x-layouts.app title="About Us" :description="str(setting('about'))->limit(155)->toString()">
    <x-page-hero
        eyebrow="About us"
        title="Building industry, trade and mobility in Ethiopia"
        :subtitle="$company.' is a multi-sector company serving government, NGOs, investors and businesses from Addis Ababa.'"
        :crumbs="['About Us' => null]"
        photo="images/journey/addis-skyline.jpg"
        position="center 65%"
    />

    {{-- ================================================================ WHO WE ARE --}}
    <section class="section">
        <div class="container-x grid grid-cols-1 items-center gap-16 lg:grid-cols-2 lg:gap-20">
            {{-- Photo composition --}}
            <div class="relative mx-auto w-full max-w-xl pb-12 lg:pb-16" data-reveal>
                <div class="absolute -top-6 -left-6 size-40 rounded-[2rem] bg-brand-50" aria-hidden="true"></div>
                <div class="absolute -right-4 bottom-0 size-56 rounded-full bg-navy-50" aria-hidden="true"></div>

                <x-photo path="images/sections/industrial-plant-site.jpg" sizes="(max-width: 640px) 65vw, 510px" alt="Industrial plant" loading="lazy" decoding="async"
                     class="relative aspect-[4/3] w-[88%] rounded-[2rem] object-cover shadow-lift" />

                <x-photo path="images/sections/addis-business-district.jpg" sizes="(max-width: 640px) 40vw, 300px" alt="Addis Ababa business district" loading="lazy" decoding="async"
                     class="absolute right-0 bottom-0 aspect-[4/3] w-[52%] rounded-[1.5rem] object-cover shadow-lift ring-8 ring-white" />

                @if ($reg = setting('registration_no'))
                    <div class="absolute top-8 -right-2 hidden items-center gap-3 rounded-2xl bg-white/95 px-4 py-3 shadow-lift ring-1 ring-navy-100 backdrop-blur sm:flex lg:-right-6">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-navy-800 text-white"><x-heroicon-o-check-badge class="size-5" /></span>
                        <span class="leading-tight">
                            <span class="block text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Registered company</span>
                            <span class="block text-sm font-extrabold text-navy-900">Reg. No. {{ $reg }}</span>
                            <span class="block text-[11px] text-ink-500">{{ \App\Support\CompanyProfile::ENTITY }}</span>
                        </span>
                    </div>
                @endif
            </div>

            {{-- Copy --}}
            <div data-reveal style="--reveal-delay: 120ms">
                <p class="eyebrow">Who we are</p>
                <h2 class="h-section mt-4 text-balance">One company, many ways to help you move forward</h2>
                <div class="mt-6 space-y-4 text-[15px] leading-relaxed text-ink-600">
                    @foreach (preg_split('/\R{2,}/', (string) setting('about')) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <dl class="mt-10 grid grid-cols-3 divide-x divide-navy-100 rounded-2xl bg-navy-50/60 py-5 ring-1 ring-navy-100">
                    @foreach (['Business sectors' => $services->count(), 'Working steps' => count(\App\Support\CompanyProfile::METHOD), 'Rental vehicles' => $fleetCount.'+'] as $label => $number)
                        <div class="px-5">
                            <dd class="text-3xl font-extrabold text-navy-900">{{ $number }}</dd>
                            <dt class="mt-1 text-xs text-ink-500">{{ $label }}</dt>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('services') }}" wire:navigate.hover class="btn btn-primary">Our services <x-heroicon-m-arrow-right class="size-4" /></a>
                    <a href="{{ route('contact') }}" wire:navigate.hover class="btn btn-outline">Contact us</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================ VISION & MISSION --}}
    @if (setting('vision') || setting('mission'))
        <section class="relative overflow-hidden bg-hero py-20 text-white sm:py-24">
            <div class="pointer-events-none absolute -top-32 -right-32 size-96 rounded-full bg-brand-600/15 blur-3xl"></div>
            <div class="container-x relative">
                <div class="mx-auto max-w-2xl text-center" data-reveal>
                    <p class="inline-flex items-center gap-3 text-xs font-bold tracking-[0.3em] text-white/70 uppercase">
                        <span class="h-0.5 w-8 rounded-full bg-brand-500"></span>Our purpose<span class="h-0.5 w-8 rounded-full bg-brand-500"></span>
                    </p>
                    <h2 class="mt-4 text-3xl font-extrabold sm:text-4xl">What drives us</h2>
                </div>

                <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2">
                    @foreach (array_filter(['Our vision' => setting('vision'), 'Our mission' => setting('mission')]) as $label => $text)
                        <figure class="relative rounded-3xl bg-white/[0.06] p-8 ring-1 ring-white/10 backdrop-blur-sm sm:p-10" data-reveal style="--reveal-delay: {{ $loop->index * 120 }}ms">
                            <svg class="absolute top-6 right-8 size-16 text-white/[0.07]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.6 18.6c-1-1.1-1.6-2.3-1.6-4.3 0-3.5 2.5-6.6 6-8.2l.9 1.4C6.6 9.2 6 11.3 5.7 12.6c.6-.3 1.4-.4 2.2-.3 2 .2 3.6 1.8 3.6 3.9a4 4 0 0 1-4 4c-1.2 0-2.3-.6-2.9-1.6Zm10 0c-1-1.1-1.6-2.3-1.6-4.3 0-3.5 2.5-6.6 6-8.2l.9 1.4c-3.3 1.7-3.9 3.8-4.2 5.1.6-.3 1.4-.4 2.2-.3 2 .2 3.6 1.8 3.6 3.9a4 4 0 0 1-4 4c-1.2 0-2.3-.6-2.9-1.6Z"/></svg>
                            <figcaption class="flex items-center gap-3">
                                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 shadow-glow">
                                    @if ($loop->first)
                                        <x-heroicon-o-eye class="size-5" />
                                    @else
                                        <x-heroicon-o-flag class="size-5" />
                                    @endif
                                </span>
                                <span class="text-sm font-bold tracking-[0.15em] text-white/80 uppercase">{{ $label }}</span>
                            </figcaption>
                            <blockquote class="mt-6 text-xl leading-relaxed font-semibold text-white/95 sm:text-2xl">{{ $text }}</blockquote>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================================================================ VALUES --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Our values</p>
                <h2 class="h-section mt-4">What we stand for</h2>
                <p class="mt-4 text-ink-500">The principles behind every project, contract and delivery.</p>
            </div>

            <div class="mt-14 grid grid-cols-1 gap-6 sm:grid-cols-3">
                @foreach ($values as $i => $value)
                    <div class="group relative overflow-hidden rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100 transition duration-500 hover:-translate-y-1.5 hover:shadow-lift" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <span class="absolute top-4 right-6 text-6xl leading-none font-extrabold text-navy-50 transition duration-500 group-hover:text-brand-50" aria-hidden="true">0{{ $i + 1 }}</span>
                        <span class="relative flex size-12 items-center justify-center rounded-2xl bg-navy-800 text-white transition duration-500 group-hover:bg-brand-600">
                            <x-dynamic-component :component="$value['icon']" class="size-6" />
                        </span>
                        <h3 class="relative mt-6 text-lg font-extrabold text-navy-900">{{ $value['title'] }}</h3>
                        <p class="relative mt-2 text-sm leading-relaxed text-ink-500">{{ $value['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ ADVANTAGES & METHOD --}}
    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Why Bittech</p>
                <h2 class="h-section mt-4">Our competitive advantages</h2>
            </div>
            <div class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-3">
                @foreach (\App\Support\CompanyProfile::ADVANTAGES as $i => $advantage)
                    <div class="rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-dynamic-component :component="$advantage['icon']" class="size-6" /></span>
                        <h3 class="mt-5 text-lg font-extrabold text-navy-900">{{ $advantage['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $advantage['text'] }}</p>
                    </div>
                @endforeach
            </div>

            <h2 class="h-section mt-20 text-center" data-reveal>How we work</h2>
            <x-method-steps class="mt-10" />
        </div>
    </section>

    {{-- ================================================================ CLIENTS --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Who we serve</p>
                <h2 class="h-section mt-4">Solutions for every kind of client</h2>
            </div>
            <x-client-segments class="mt-12" />
        </div>
    </section>

    {{-- ================================================================ BUSINESS SECTORS --}}
    @if ($services->isNotEmpty())
        <section class="section">
            <div class="container-x">
                <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end" data-reveal>
                    <div>
                        <p class="eyebrow">Our business</p>
                        <h2 class="h-section mt-4">Four sectors, one standard of service</h2>
                    </div>
                    <a href="{{ route('services') }}" wire:navigate.hover class="btn btn-outline shrink-0">All services <x-heroicon-m-arrow-right class="size-4" /></a>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($services as $i => $service)
                        @php($cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER))
                        <a href="{{ route('services.show', $service) }}" wire:navigate.hover data-reveal style="--reveal-delay: {{ ($i % 2) * 100 }}ms"
                           class="group flex flex-col items-stretch overflow-hidden rounded-3xl bg-white shadow-card ring-1 ring-navy-100 transition duration-500 hover:-translate-y-1 hover:shadow-lift min-[460px]:flex-row">
                            <div class="relative aspect-[16/9] shrink-0 overflow-hidden bg-navy-50 min-[460px]:aspect-auto min-[460px]:w-2/5">
                                @if ($cover)
                                    <img style="{{ photo_preview($cover->file_name) }}" src="{{ $cover->getUrl('card') }}" alt="{{ $service->title }}" loading="lazy" decoding="async"
                                         class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                    <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-5" />
                                </span>
                                <h3 class="mt-4 font-extrabold text-navy-900">{{ $service->title }}</h3>
                                <p class="mt-2 flex-1 text-sm leading-relaxed text-ink-500">{{ str($service->summary)->limit(120, '…', preserveWords: true) }}</p>
                                <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-brand-600">
                                    Learn more <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" />
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================================================================ VISIT / CTA --}}
    <section class="pb-20 sm:pb-28">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-[2rem] bg-navy-950 text-white shadow-lift" data-reveal>
                <x-photo path="images/journey/entoto-highlands.jpg" alt="" loading="lazy" decoding="async"
                     class="absolute inset-0 size-full object-cover opacity-60" />
                <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/30"></div>

                <div class="relative grid grid-cols-1 gap-10 px-7 py-12 sm:px-12 sm:py-16 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <p class="font-script text-3xl text-gold-300 sm:text-4xl">Ready when you are</p>
                        <h2 class="mt-2 text-3xl font-extrabold text-balance sm:text-4xl">Visit us, call us, or write to us</h2>
                        <p class="mt-4 max-w-lg text-white/75">Tell us about your project, shipment, investment or trip and we'll point you to the right team.</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="{{ route('contact') }}" wire:navigate.hover class="btn btn-primary btn-lg shadow-lg shadow-brand-600/30">Contact us</a>
                            @if ($wa)
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp us</a>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-4 rounded-3xl bg-white/[0.07] p-6 ring-1 ring-white/15 backdrop-blur-md">
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="flex gap-3 transition hover:text-brand-200">
                            <x-heroicon-o-map-pin class="mt-0.5 size-5 shrink-0 text-brand-400" />
                            <span class="text-sm leading-relaxed">{{ setting('address') }}<span class="mt-1 block text-xs font-semibold text-white/60">Open in Google Maps →</span></span>
                        </a>
                        @if ($phone)
                            <a href="{{ tel_href($phone) }}" class="flex items-center gap-3 text-sm transition hover:text-brand-200">
                                <x-heroicon-o-phone class="size-5 shrink-0 text-brand-400" />{{ $phone }}
                            </a>
                        @endif
                        @if ($email = setting('email'))
                            <a href="mailto:{{ $email }}" class="flex items-center gap-3 text-sm transition hover:text-brand-200">
                                <x-heroicon-o-envelope class="size-5 shrink-0 text-brand-400" />{{ $email }}
                            </a>
                        @endif
                        @if ($hours)
                            <div class="flex gap-3 border-t border-white/10 pt-4">
                                <x-heroicon-o-clock class="mt-0.5 size-5 shrink-0 text-brand-400" />
                                <dl class="grid flex-1 gap-1 text-sm">
                                    @foreach ($hours as $h)
                                        <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-white/70">{{ $h['days'] }}</dt><dd class="font-semibold whitespace-nowrap">{{ $h['hours'] ?? '' }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
