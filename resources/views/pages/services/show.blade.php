@php
    $cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER);
    $phone = setting('phone');
@endphp

<x-layouts.app :title="$service->title" :description="str($service->summary)->limit(155)->toString()" :image="$cover?->getUrl('large')">
    <x-page-hero
        eyebrow="Business sector"
        :title="$service->title"
        :subtitle="$service->summary"
        :crumbs="['Services' => route('services'), $service->title => null]"
        :image="$cover?->getUrl('large')"
        :srcset="$cover ? $cover->getUrl('card').' 800w, '.$cover->getUrl('large').' 1600w' : null"
    >
        <div class="mt-8 flex animate-fade-up flex-wrap gap-3 [animation-delay:180ms]">
            <a href="#enquiry" class="btn btn-primary btn-lg">Request a consultation</a>
            @if ($service->isRental())
                <a href="{{ route('vehicles.index') }}" wire:navigate.hover class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15">Browse vehicles</a>
            @elseif ($phone)
                <a href="{{ tel_href($phone) }}" class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15"><x-heroicon-o-phone class="size-5" /> {{ $phone }}</a>
            @endif
        </div>
    </x-page-hero>

    @if ($service->isRental())
        <nav aria-label="Car rental" class="container-x pt-8">
            <ul class="flex flex-wrap gap-2">
                @foreach ([
                    'All rental cars' => route('vehicles.index'), 'Rates & pricing' => route('rates'), 'How to rent' => route('how-to-rent'),
                    'Chauffeur & airport' => route('chauffeur'), 'Corporate rental' => route('corporate'),
                    'Cars for sale' => route('vehicles.index', ['listing' => 'sale']), 'Check my booking' => route('booking.lookup'),
                ] as $label => $href)
                    <li><a href="{{ $href }}" wire:navigate.hover class="chip bg-navy-50 px-4 py-2 text-sm text-navy-800 ring-1 ring-navy-100 transition hover:text-brand-600">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <section class="section">
        <div class="container-x grid grid-cols-1 items-start gap-10 lg:grid-cols-2">
            <div data-reveal>
                <p class="eyebrow">Overview</p>
                <h2 class="h-section mt-4">What we do</h2>
                @if ($service->description)
                    <div class="prose-content mt-6">{!! safe_html($service->description) !!}</div>
                @endif
            </div>
            @if ($service->highlights)
                <ul class="grid gap-3" data-reveal style="--reveal-delay: 100ms">
                    @foreach ($service->highlights as $point)
                        <li class="flex items-center gap-4 rounded-2xl bg-white p-5 shadow-card ring-1 ring-navy-100">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-heroicon-m-check class="size-5" /></span>
                            <span class="font-bold text-navy-900">{{ $point }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($service->offerings)
            <div class="container-x mt-16">
                <h2 class="h-section" data-reveal>Our services in detail</h2>
                <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($service->offerings as $i => $offering)
                        <article class="rounded-3xl bg-white p-6 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ ($i % 3) * 90 }}ms">
                            <span class="text-3xl font-extrabold text-brand-200">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="mt-3 text-lg font-extrabold text-navy-900">{{ $offering['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $offering['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    @if ($service->audiences)
        <section class="bg-navy-band py-14 text-white sm:py-20">
            <div class="container-x grid grid-cols-1 gap-8 lg:grid-cols-[1fr_1.6fr] lg:items-center">
                <div data-reveal>
                    <h2 class="text-3xl font-extrabold">Who it's for</h2>
                    <p class="mt-3 text-navy-200">For example the clients listed here, and anyone else with a similar need.</p>
                </div>
                <ul class="flex flex-wrap gap-3" data-reveal>
                    @foreach ($service->audiences as $audience)
                        <li class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold ring-1 ring-white/20">{{ $audience }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="section bg-navy-50/60">
        <div class="container-x">
            <div class="max-w-xl" data-reveal>
                <p class="eyebrow">How it works</p>
                <h2 class="h-section mt-4">From first meeting to delivery</h2>
            </div>
            @if ($service->process)
                <ol class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($service->process as $i => $step)
                        <li class="rounded-3xl bg-white p-6 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
                            <span class="flex size-11 items-center justify-center rounded-full bg-brand-600 font-extrabold text-on-brand">{{ $i + 1 }}</span>
                            <h3 class="mt-5 font-extrabold text-navy-900">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            @else
                <x-method-steps class="mt-10" />
            @endif
        </div>
    </section>

    @if ($service->requirements || $service->faqs)
        <section class="section">
            <div class="container-x grid grid-cols-1 items-start gap-10 lg:grid-cols-2">
                @if ($service->requirements)
                    <div data-reveal>
                        <h2 class="h-section">What to tell us</h2>
                        <p class="mt-3 text-ink-500">Having these ready helps us answer you with a useful offer.</p>
                        <ul class="mt-6 grid gap-3">
                            @foreach ($service->requirements as $need)
                                <li class="flex items-start gap-3 text-sm font-semibold text-ink-800"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-600" />{{ $need }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($service->faqs)
                    <div data-reveal>
                        <h2 class="h-section">Common questions</h2>
                        <div class="mt-6 divide-y divide-navy-100 rounded-2xl bg-white shadow-card ring-1 ring-navy-100">
                            @foreach ($service->faqs as $faq)
                                <details class="group px-5">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 font-bold text-navy-900">
                                        {{ $faq['question'] }}
                                        <x-heroicon-m-plus class="size-4 shrink-0 text-brand-600 transition group-open:rotate-45" />
                                    </summary>
                                    <p class="pb-4 text-sm leading-relaxed text-ink-600">{{ $faq['answer'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section id="enquiry" class="section scroll-mt-24">
        <div class="container-x grid grid-cols-1 gap-10 lg:grid-cols-[1fr_1.5fr]">
            <div data-reveal>
                <p class="eyebrow">Talk to us</p>
                <h2 class="h-section mt-4">Ask about {{ $service->title }}</h2>
                <p class="mt-4 text-ink-600">Tell us what you need and our team will get back to you.</p>

                @if ($others->isNotEmpty())
                    <p class="mt-10 text-sm font-bold text-navy-900">Our other sectors</p>
                    <ul class="mt-3 grid gap-2">
                        @foreach ($others as $other)
                            <li>
                                <a href="{{ route('services.show', $other) }}" wire:navigate.hover class="flex items-center gap-3 rounded-2xl bg-navy-50/70 px-4 py-3 text-sm font-semibold text-navy-900 ring-1 ring-navy-100 transition hover:text-brand-600">
                                    <x-dynamic-component :component="$other->icon ?: 'heroicon-o-briefcase'" class="size-5 text-brand-600" />
                                    <span class="flex-1">{{ $other->title }}</span>
                                    <x-heroicon-m-arrow-right class="size-4" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div data-reveal style="--reveal-delay: 120ms">
                <livewire:contact-form :service="$service->slug" />
            </div>
        </div>
    </section>
</x-layouts.app>
