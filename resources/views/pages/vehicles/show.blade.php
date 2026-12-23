@php
    use Illuminate\Support\Number;

    /** @var \App\Models\Vehicle $vehicle */
    $gallery = $vehicle->getMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $forRent = $vehicle->listing_type->isForRent();
    $forSale = $vehicle->listing_type->isForSale();
    $cover = $gallery->first();

    $specs = array_filter([
        ['icon' => 'heroicon-o-user-group', 'label' => 'Seats', 'value' => $vehicle->seats],
        ['icon' => 'heroicon-o-cog-6-tooth', 'label' => 'Transmission', 'value' => $vehicle->transmission->getLabel()],
        ['icon' => 'heroicon-o-beaker', 'label' => 'Fuel', 'value' => $vehicle->fuel_type->getLabel()],
        $vehicle->year ? ['icon' => 'heroicon-o-calendar', 'label' => 'Year', 'value' => $vehicle->year] : null,
        $vehicle->engine ? ['icon' => 'heroicon-o-bolt', 'label' => 'Engine', 'value' => $vehicle->engine] : null,
        $vehicle->doors ? ['icon' => 'heroicon-o-square-2-stack', 'label' => 'Doors', 'value' => $vehicle->doors] : null,
        $vehicle->luggage ? ['icon' => 'heroicon-o-briefcase', 'label' => 'Bags', 'value' => $vehicle->luggage] : null,
        $vehicle->color ? ['icon' => 'heroicon-o-swatch', 'label' => 'Color', 'value' => $vehicle->color] : null,
    ]);

    $description = $vehicle->description ?: "The {$vehicle->full_name} is a dependable choice for city and long-distance travel.";
@endphp

<x-layouts.app
    :title="$vehicle->full_name.($forRent ? ' for Rent' : ' for Sale')"
    :description="$forRent ? 'Rent the '.$vehicle->full_name.' in Addis Ababa from '.Number::format((float) $vehicle->daily_rate).' ETB per day. '.str($description)->limit(100) : str($description)->limit(155)"
    :image="$cover?->getUrl('large')"
>
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@@context' => 'https://schema.org',
                '@type' => 'Car',
                'name' => $vehicle->full_name,
                'brand' => ['@type' => 'Brand', 'name' => $vehicle->make],
                'model' => $vehicle->model,
                'vehicleModelDate' => $vehicle->year,
                'vehicleTransmission' => $vehicle->transmission->getLabel(),
                'fuelType' => $vehicle->fuel_type->getLabel(),
                'seatingCapacity' => $vehicle->seats,
                'image' => $cover ? url($cover->getUrl('large')) : null,
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'ETB',
                    'price' => $forRent ? (float) $vehicle->daily_rate : (float) $vehicle->sale_price,
                    'availability' => 'https://schema.org/InStock',
                ],
            ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    <div class="relative bg-gradient-to-b from-navy-50 to-white">
        <div class="container-x pt-8 pb-6">
            <nav aria-label="Breadcrumb">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm text-ink-500">
                    <li><a href="{{ route('home') }}" wire:navigate.hover class="hover:text-ink-900">Home</a></li>
                    <li class="flex items-center gap-1.5"><x-heroicon-m-chevron-right class="size-4 text-ink-300" /><a href="{{ route('vehicles.index') }}" wire:navigate.hover class="hover:text-ink-900">Vehicles</a></li>
                    <li class="flex items-center gap-1.5"><x-heroicon-m-chevron-right class="size-4 text-ink-300" /><span class="font-semibold text-ink-800" aria-current="page">{{ $vehicle->name }}</span></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="container-x pb-24 lg:pb-28">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
            {{-- ============================== Left: gallery + details --}}
            <div class="lg:col-span-7 xl:col-span-8">
                {{-- Gallery --}}
                <div x-data="{ active: 0, count: {{ max(1, $gallery->count()) }},
                        go(i) { this.active = (i + this.count) % this.count; this.$refs.track.scrollTo({ left: this.$refs.track.clientWidth * this.active, behavior: 'smooth' }) } }">
                    <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-white to-navy-50 ring-1 ring-ink-100">
                        @if ($gallery->isNotEmpty())
                            <div x-ref="track" class="relative flex aspect-[3/2] snap-x snap-mandatory overflow-x-auto no-scrollbar"
                                 @scroll.debounce.80ms="active = Math.round($el.scrollLeft / $el.clientWidth)">
                                @foreach ($gallery as $i => $media)
                                    <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('large') }}"
                                         srcset="{{ $media->getUrl('card') }} 800w, {{ $media->getUrl('large') }} 1600w"
                                         sizes="(min-width: 1024px) 760px, 65vw" width="1600" height="1067"
                                         @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                                         alt="{{ $vehicle->full_name }} — photo {{ $i + 1 }}"
                                         class="size-full shrink-0 snap-center object-cover">
                                @endforeach
                            </div>
                            @if ($gallery->count() > 1)
                                <button type="button" @click="go(active - 1)" class="absolute top-1/2 left-4 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-lift backdrop-blur transition hover:scale-105" aria-label="Previous photo"><x-heroicon-m-chevron-left class="size-5" /></button>
                                <button type="button" @click="go(active + 1)" class="absolute top-1/2 right-4 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-lift backdrop-blur transition hover:scale-105" aria-label="Next photo"><x-heroicon-m-chevron-right class="size-5" /></button>
                                <span class="absolute right-4 bottom-4 chip bg-navy-900/70 text-white backdrop-blur" x-text="(active + 1) + ' / ' + count"></span>
                            @endif
                        @else
                            <div class="flex aspect-[3/2] items-center justify-center p-10 sm:p-16">
                                <x-vehicle-illustration :category="$vehicle->category" class="w-full max-w-xl animate-float" />
                            </div>
                        @endif
                        <div class="absolute top-4 left-4 flex gap-2">
                            <span class="chip bg-white/90 text-ink-800 shadow-sm backdrop-blur">{{ $vehicle->category?->name }}</span>
                            @if ($forSale)
                                <span class="chip bg-amber-100 text-amber-800 shadow-sm">For sale</span>
                            @endif
                        </div>
                    </div>

                    @if ($gallery->count() > 1)
                        <div class="relative mt-4 flex gap-3 overflow-x-auto pb-1 no-scrollbar">
                            @foreach ($gallery as $i => $media)
                                <button type="button" @click="go({{ $i }})" class="relative aspect-[3/2] w-24 shrink-0 overflow-hidden rounded-xl ring-2 transition sm:w-28"
                                        :class="active === {{ $i }} ? 'ring-brand-600' : 'ring-transparent opacity-70 hover:opacity-100'" aria-label="Show photo {{ $i + 1 }}">
                                    <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('thumb') }}" width="480" height="320" loading="lazy" alt="" class="size-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Title --}}
                <div class="mt-8 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight text-ink-950 sm:text-4xl">{{ $vehicle->name }}</h1>
                        <p class="mt-1 text-lg text-ink-500">{{ $vehicle->year }} · {{ $vehicle->category?->name }}</p>
                    </div>
                    @if ($forRent)
                        @if ($vehicle->status === \App\Enums\VehicleStatus::Rented)
                            <span class="chip bg-amber-50 px-3 py-1.5 text-sm text-amber-800"><span class="size-2 rounded-full bg-amber-500"></span> Currently rented — book future dates</span>
                        @else
                            <span class="chip bg-emerald-50 px-3 py-1.5 text-sm text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> Available</span>
                        @endif
                    @endif
                </div>

                {{-- Specs --}}
                <dl class="mt-6 grid grid-cols-2 gap-2.5 sm:mt-8 sm:grid-cols-3 sm:gap-3">
                    @foreach ($specs as $spec)
                        <div class="rounded-2xl bg-ink-50 p-3.5 sm:p-4">
                            <x-dynamic-component :component="$spec['icon']" class="size-5 text-brand-600" />
                            <dt class="mt-2.5 text-xs font-medium text-ink-500 sm:mt-3">{{ $spec['label'] }}</dt>
                            <dd class="mt-0.5 text-sm font-bold text-ink-950 sm:text-base">{{ $spec['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Description --}}
                <div class="mt-10">
                    <h2 class="text-xl font-bold text-ink-950">About this vehicle</h2>
                    <p class="mt-3 leading-relaxed whitespace-pre-line text-ink-600">{{ $description }}</p>
                </div>

                @if (! empty($vehicle->features))
                    <div class="mt-10">
                        <h2 class="text-xl font-bold text-ink-950">Features</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($vehicle->features as $feature)
                                <li class="flex items-center gap-3 text-ink-700">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-50"><x-heroicon-m-check class="size-4 text-emerald-600" /></span>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($forRent)
                    <div class="mt-10">
                        <h2 class="text-xl font-bold text-ink-950">Rental rates</h2>
                        <div class="mt-4 overflow-hidden rounded-2xl ring-1 ring-ink-100">
                            <table class="w-full text-left text-sm">
                                <tbody class="divide-y divide-ink-100">
                                    <tr><th class="bg-ink-50/60 px-5 py-3.5 font-semibold text-ink-700">1 – 6 days</th><td class="px-5 py-3.5 font-bold text-ink-950">{{ etb($vehicle->daily_rate) }} / day</td></tr>
                                    @if ($vehicle->weekly_rate)
                                        <tr><th class="bg-ink-50/60 px-5 py-3.5 font-semibold text-ink-700">7 – 29 days</th><td class="px-5 py-3.5 font-bold text-ink-950">{{ etb($vehicle->weekly_rate) }} / day</td></tr>
                                    @endif
                                    @if ($vehicle->monthly_rate)
                                        <tr><th class="bg-ink-50/60 px-5 py-3.5 font-semibold text-ink-700">30+ days</th><td class="px-5 py-3.5 font-bold text-ink-950">{{ etb($vehicle->monthly_rate) }} / day</td></tr>
                                    @endif
                                    @if ($vehicle->driver_daily_rate)
                                        <tr><th class="bg-ink-50/60 px-5 py-3.5 font-semibold text-ink-700">Driver {{ $vehicle->driver_required ? '(included)' : '(optional)' }}</th><td class="px-5 py-3.5 font-bold text-ink-950">+{{ etb($vehicle->driver_daily_rate) }} / day</td></tr>
                                    @endif
                                    @if ((float) $vehicle->deposit_amount > 0)
                                        <tr><th class="bg-ink-50/60 px-5 py-3.5 font-semibold text-ink-700">Security deposit</th><td class="px-5 py-3.5 font-bold text-ink-950">{{ etb($vehicle->deposit_amount) }} <span class="font-normal text-ink-500">(refundable)</span></td></tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        @if (setting('booking_notice'))
                            <p class="mt-4 flex gap-2 text-sm text-ink-500"><x-heroicon-o-information-circle class="size-5 shrink-0" /> {{ setting('booking_notice') }}</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- ============================== Right: booking / inquiry --}}
            <aside class="lg:col-span-5 xl:col-span-4">
                <div class="space-y-4 lg:sticky lg:top-24">
                    @if ($forRent)
                        <livewire:booking-form :vehicle="$vehicle" :from="$from" :to="$to" />
                    @endif

                    @if ($forSale)
                        <div class="card overflow-hidden">
                            <div class="bg-amber-50 px-6 py-5">
                                <p class="text-xs font-semibold tracking-wider text-amber-800 uppercase">For sale</p>
                                <p class="mt-1 text-3xl font-extrabold text-ink-950">{{ etb($vehicle->sale_price) }}</p>
                            </div>
                            <div class="p-6">
                                <p class="text-sm text-ink-600">Interested in buying this vehicle? Send us an inquiry and we'll arrange a viewing.</p>
                                <a href="{{ route('contact', ['vehicle' => $vehicle->slug]) }}" wire:navigate.hover class="btn btn-dark btn-lg mt-5 w-full">Inquire about this vehicle</a>
                            </div>
                        </div>
                    @endif

                    <div class="card flex items-center gap-4 p-5">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-heroicon-o-chat-bubble-left-right class="size-6" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-ink-950">Questions?</p>
                            <p class="text-sm text-ink-500">Talk to our team directly.</p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ tel_href(setting('phone')) }}" class="btn btn-light btn-sm p-2.5" aria-label="Call us"><x-heroicon-o-phone class="size-5" /></a>
                            @if ($wa = whatsapp_url('Hello, I have a question about the '.$vehicle->full_name.' ('.route('vehicles.show', $vehicle).')'))
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm p-2.5" aria-label="WhatsApp us"><x-heroicon-o-chat-bubble-oval-left class="size-5" /></a>
                            @endif
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- Similar --}}
        @if ($similar->isNotEmpty())
            <section class="mt-14 border-t border-ink-100 pt-12 sm:mt-20 sm:pt-16">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="h-section text-2xl sm:text-3xl">Similar vehicles</h2>
                    <a href="{{ route('vehicles.index', ['category' => $vehicle->category?->slug]) }}" wire:navigate.hover class="shrink-0 text-sm font-bold text-brand-700 hover:text-brand-800">See all {{ $vehicle->category?->name }}</a>
                </div>
                {{-- Phones: a swipe row (the next card peeks in), instead of a long stack of full cards. --}}
                <div class="mt-6 relative flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3 no-scrollbar max-sm:-mx-4 max-sm:px-4 max-sm:scroll-px-4 sm:mt-8 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:pb-0 lg:grid-cols-3">
                    @foreach ($similar as $other)
                        <x-vehicle-card :vehicle="$other" class="max-sm:w-[84vw] max-sm:max-w-sm max-sm:shrink-0 max-sm:snap-start" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Mobile sticky action bar --}}
    @if ($forRent)
        <div class="sticky-cta fixed inset-x-0 bottom-0 z-30 border-t border-ink-100 bg-white/95 px-4 py-3 shadow-[0_-10px_30px_-15px_rgb(15_27_56/0.18)] backdrop-blur-xl lg:hidden pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-lg leading-tight font-extrabold text-ink-950">{{ Number::format((float) $vehicle->daily_rate) }} <span class="text-xs font-semibold text-ink-500">ETB/day</span></p>
                    <p class="truncate text-xs text-ink-500">{{ $vehicle->name }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if (setting('phone'))
                        <a href="{{ tel_href(setting('phone')) }}" class="btn btn-light btn-sm p-2.5" aria-label="Call us">
                            <x-heroicon-o-phone class="size-5" />
                        </a>
                    @endif
                    <a href="#book" class="btn btn-primary">Book now</a>
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
