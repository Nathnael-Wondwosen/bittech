@php
    $phone = setting('phone');
    $email = setting('email');
    $wa = whatsapp_url('Hello BitTech, I would like to discuss a corporate / long-term rental.');

    $clients = [
        ['icon' => 'heroicon-o-globe-alt', 'title' => 'NGOs & international organisations', 'text' => 'Reliable 4×4s and minibuses for programmes in Addis and in the field.'],
        ['icon' => 'heroicon-o-building-library', 'title' => 'Embassies & missions', 'text' => 'Well-presented vehicles and discreet, professional drivers.'],
        ['icon' => 'heroicon-o-building-office-2', 'title' => 'Companies & projects', 'text' => 'Pool cars and pickups for staff, site visits and long-running projects.'],
        ['icon' => 'heroicon-o-users', 'title' => 'Events & delegations', 'text' => 'Several vehicles with drivers for conferences, visits and weddings.'],
    ];

    $benefits = [
        ['title' => 'Monthly rates', 'text' => 'Our lowest prices per day apply to long rentals, and larger contracts get a tailored quote.'],
        ['title' => 'Professional drivers', 'text' => 'Experienced local drivers who know the city and the roads beyond it.'],
        ['title' => 'One point of contact', 'text' => 'A single person at our office who knows your account and your vehicles.'],
        ['title' => 'Flexible fleet', 'text' => 'SUVs, sedans, pickups and minibuses: combine the vehicles your team needs.'],
    ];
@endphp

<x-layouts.app title="Corporate & Long-term Car Rental" description="Long-term and fleet car rental in Addis Ababa for NGOs, embassies, companies and projects: monthly rates, professional drivers and one point of contact.">
    <x-page-hero
        eyebrow="Corporate rental"
        title="Vehicles for your organisation, handled for you"
        subtitle="Monthly and long-term rentals for NGOs, embassies, companies and projects, with or without drivers and with one team taking care of it all."
        :crumbs="['Car Rental' => route('vehicles.index'), 'Corporate Rental' => null]"
        :image="asset('images/services/investment-consultancy.jpg')"
        position="center 45%"
    >
        <div class="mt-8 flex animate-fade-up flex-wrap gap-3 [animation-delay:180ms]">
            <a href="#offer" class="btn btn-primary btn-lg">Request an offer</a>
            @if ($phone)
                <a href="{{ tel_href($phone) }}" class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15"><x-heroicon-o-phone class="size-5" /> {{ $phone }}</a>
            @endif
        </div>
    </x-page-hero>

    {{-- ================================================================ WHO WE WORK WITH --}}
    <section class="section">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Who we work with</p>
                <h2 class="h-section mt-4">Built for organisations on the move</h2>
            </div>
            <div class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($clients as $i => $client)
                    <div class="group rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100 transition duration-500 hover:-translate-y-1.5 hover:shadow-lift" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-navy-800 text-white transition duration-500 group-hover:bg-brand-600"><x-dynamic-component :component="$client['icon']" class="size-6" /></span>
                        <h3 class="mt-5 font-extrabold text-navy-900">{{ $client['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $client['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ WHY US --}}
    <section class="relative overflow-hidden bg-hero py-20 text-white sm:py-24">
        <div class="pointer-events-none absolute -top-24 -left-24 size-96 rounded-full bg-brand-600/15 blur-3xl"></div>
        <div class="container-x relative grid grid-cols-1 gap-12 lg:grid-cols-2 lg:items-center">
            <div data-reveal>
                <p class="inline-flex items-center gap-3 text-xs font-bold tracking-[0.3em] text-white/70 uppercase"><span class="h-0.5 w-8 rounded-full bg-brand-500"></span>Why BitTech</p>
                <h2 class="mt-4 text-3xl font-extrabold text-balance sm:text-4xl">Less admin for your team, more time for your work</h2>
                <p class="mt-4 max-w-lg text-white/75">Tell us how many vehicles you need and for how long. We'll suggest the right mix and a price that fits your budget.</p>
                @if ($fleetCount)
                    <dl class="mt-10 flex flex-wrap gap-x-10 gap-y-6">
                        <div><dd class="text-4xl font-extrabold">{{ $fleetCount }}+</dd><dt class="mt-1 text-sm text-white/60">Rental vehicles</dt></div>
                        @foreach ($categories->where('vehicles_count', '>', 0)->take(3) as $cat)
                            <div><dd class="text-4xl font-extrabold">{{ $cat->vehicles_count }}</dd><dt class="mt-1 text-sm text-white/60">{{ $cat->name }}</dt></div>
                        @endforeach
                    </dl>
                @endif
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($benefits as $i => $b)
                    <div class="rounded-3xl bg-white/[0.06] p-6 ring-1 ring-white/10 backdrop-blur-sm" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                        <x-heroicon-s-check-badge class="size-7 text-brand-400" />
                        <h3 class="mt-4 font-extrabold">{{ $b['title'] }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-white/70">{{ $b['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ OFFER FORM --}}
    <section id="offer" class="section scroll-mt-24">
        <div class="container-x grid grid-cols-1 gap-10 lg:grid-cols-[1fr_1.5fr]">
            <div data-reveal>
                <p class="eyebrow">Get a quote</p>
                <h2 class="h-section mt-4">Tell us what you need</h2>
                <p class="mt-4 text-ink-600">Fill in the form and we'll get back to you with a tailored offer, usually within one business day.</p>

                <ol class="mt-8 space-y-5">
                    @foreach (['Send your request' => 'A few details about your organisation and needs.', 'We prepare an offer' => 'Vehicles, drivers and pricing that fit your project.', 'Sign & drive' => 'We agree the contract and have the vehicles ready.'] as $title => $text)
                        <li class="flex gap-4">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-extrabold text-brand-600 ring-1 ring-brand-100">{{ $loop->iteration }}</span>
                            <span><span class="block font-bold text-navy-900">{{ $title }}</span><span class="block text-sm text-ink-500">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-10 space-y-3 rounded-3xl bg-navy-50/70 p-6 ring-1 ring-navy-100">
                    <p class="text-sm font-bold text-navy-900">Prefer to talk?</p>
                    @if ($phone)
                        <a href="{{ tel_href($phone) }}" class="flex items-center gap-3 text-sm text-navy-800 hover:text-brand-600"><x-heroicon-o-phone class="size-5 text-brand-600" />{{ $phone }}</a>
                    @endif
                    @if ($email)
                        <a href="mailto:{{ $email }}" class="flex items-center gap-3 text-sm text-navy-800 hover:text-brand-600"><x-heroicon-o-envelope class="size-5 text-brand-600" />{{ $email }}</a>
                    @endif
                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm mt-2">WhatsApp us</a>
                    @endif
                </div>
            </div>

            <div data-reveal style="--reveal-delay: 120ms">
                <livewire:corporate-enquiry-form />
            </div>
        </div>
    </section>
</x-layouts.app>
