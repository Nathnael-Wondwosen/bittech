<x-layouts.app title="Our Services" description="Car rent & vehicle sales, import & logistics, industry plant and investment consultancy — the services of Bittech General Trading P.L.C. in Addis Ababa.">
    <x-page-hero
        eyebrow="What we do"
        title="Services built around your goals"
        :subtitle="setting('company_name').' serves individuals, businesses and organisations across four business sectors.'"
        :crumbs="['Services' => null]"
    >
        <div class="mt-8 flex flex-wrap gap-2">
            @foreach ($services as $service)
                <a href="#{{ $service->slug }}" class="chip bg-white px-4 py-2 text-sm text-ink-700 ring-1 ring-ink-200 transition hover:text-brand-700 hover:ring-brand-300">
                    <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-4" />
                    {{ $service->title }}
                </a>
            @endforeach
        </div>
    </x-page-hero>

    <div class="pb-20 sm:pb-28">
        @foreach ($services as $i => $service)
            @php
                $cover = $service->getFirstMedia(\App\Models\Service::MEDIA_COVER);
                $isRental = $service->isRental();
            @endphp
            <section id="{{ $service->slug }}" class="scroll-mt-24 py-12 sm:py-16">
                <div class="container-x grid grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-16">
                    <div @class(['relative', 'lg:order-2' => $i % 2 === 1]) data-reveal>
                        <div class="relative overflow-hidden rounded-[2rem] shadow-lift">
                            @if ($cover)
                                <img style="{{ photo_preview($cover->file_name) }}" src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('card') }} 800w, {{ $cover->getUrl('large') }} 1600w"
                                     sizes="(min-width: 1024px) 600px, 65vw" width="1600" height="900" loading="lazy"
                                     alt="{{ $service->title }}" class="aspect-[16/10] w-full object-cover">
                            @else
                                <div @class([
                                    'relative flex aspect-[16/10] items-center justify-center bg-gradient-to-br',
                                    'from-brand-600 to-brand-900' => $i % 2 === 0,
                                    'from-navy-700 to-navy-900' => $i % 2 === 1,
                                ])>
                                    <div class="pointer-events-none absolute inset-0 bg-grid-light"></div>
                                    <div class="pointer-events-none absolute -bottom-20 -left-10 size-72 rounded-full bg-white/10 blur-3xl"></div>
                                    <div class="relative flex size-28 items-center justify-center rounded-[2rem] bg-white/10 ring-1 ring-white/20 backdrop-blur sm:size-36">
                                        <x-dynamic-component :component="$service->icon ?: 'heroicon-o-briefcase'" class="size-14 text-white sm:size-20" />
                                    </div>
                                </div>
                            @endif
                        </div>
                        <span class="absolute -top-4 -left-4 flex size-14 items-center justify-center rounded-2xl bg-white text-xl font-extrabold text-ink-950 shadow-lift ring-1 ring-ink-100">
                            {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <div data-reveal style="--reveal-delay: 100ms">
                        <h2 class="h-section">{{ $service->title }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-ink-700">{{ $service->summary }}</p>
                        @if ($service->description)
                            <div class="prose-content mt-5">{!! safe_html($service->description) !!}</div>
                        @endif
                        @if (! empty($service->highlights))
                            <ul class="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @foreach ($service->highlights as $point)
                                    <li class="flex items-start gap-3 text-sm font-medium text-ink-800">
                                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><x-heroicon-m-check class="size-3.5" /></span>
                                        {{ $point }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="mt-9 flex flex-wrap gap-3">
                            @if ($isRental)
                                <a href="{{ route('vehicles.index') }}" wire:navigate.hover class="btn btn-primary">Browse vehicles <x-heroicon-m-arrow-right class="size-4" /></a>
                            @endif
                            <a href="{{ route('services.show', $service) }}" wire:navigate.hover class="btn btn-navy">Learn more</a>
                            <a href="{{ route('contact', ['service' => $service->slug]) }}" wire:navigate.hover class="btn btn-light">
                                Ask about this service
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
