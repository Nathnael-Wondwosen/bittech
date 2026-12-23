{{--
    Vehicle card (fleet grid style).
    $available: true/false when the visitor searched for dates (computed availability), null otherwise (uses status).
    $dates: ['from' => ..., 'to' => ...] passed through to the details page so the booking form is pre-filled.
--}}
@props(['vehicle', 'available' => null, 'dates' => []])

@php
    /** @var \App\Models\Vehicle $vehicle */
    $media = $vehicle->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $forRent = $vehicle->listing_type->isForRent();
    $url = route('vehicles.show', array_filter(['vehicle' => $vehicle, 'from' => $dates['from'] ?? null, 'to' => $dates['to'] ?? null]));
    $wa = whatsapp_url(($forRent ? 'Hello BitTech, I would like to rent the ' : 'Hello BitTech, I am interested in buying the ').$vehicle->full_name.'.');

    [$badgeText, $badgeClass] = match (true) {
        ! $forRent => null,
        $available === true => ['Available for your dates', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        $available === false => ['Booked for your dates', 'bg-ink-100 text-ink-600 ring-ink-200'],
        $vehicle->status === \App\Enums\VehicleStatus::Rented => ['On rent now', 'bg-amber-50 text-amber-700 ring-amber-200'],
        default => ['Available', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
    } ?? [null, null];
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-3xl bg-white shadow-card ring-1 ring-navy-100 transition duration-300 hover:-translate-y-1 hover:shadow-lift active:scale-[0.99]']) }}>
    {{-- Title --}}
    <div class="flex items-center justify-between gap-2 px-5 pt-4 pb-2">
        <p class="text-[15px] font-extrabold text-navy-900">
            {{ $forRent ? 'Rent' : 'For' }} <span class="text-brand-600">{{ $forRent ? ($vehicle->category?->name ?? 'Car') : 'Sale' }}</span>
        </p>
        @if ($badgeText)
            <span class="chip ring-1 {{ $badgeClass }} px-2 py-0.5 text-[10.5px]">
                @if ($available !== false)<span class="size-1.5 rounded-full bg-current"></span>@endif
                {{ $badgeText }}
            </span>
        @endif
    </div>

    {{-- Picture --}}
    <a href="{{ $url }}" wire:navigate.hover class="relative block aspect-[16/10] overflow-hidden bg-gradient-to-b from-white to-navy-50" tabindex="-1" aria-hidden="true">
        @if ($media)
            <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('card') }}"
                 srcset="{{ $media->getUrl('thumb') }} 480w, {{ $media->getUrl('card') }} 800w"
                 sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw"
                 width="800" height="533" loading="lazy" decoding="async"
                 alt="{{ $vehicle->full_name }}"
                 class="size-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <span class="flex size-full items-end justify-center px-6 pb-4">
                <x-vehicle-illustration :category="$vehicle->category" class="w-[88%] transition duration-700 group-hover:scale-105" />
            </span>
        @endif
    </a>

    {{-- Navy spec strip --}}
    <dl class="flex items-center justify-between gap-3 bg-navy-800 px-5 py-2.5 text-[11px] font-semibold text-navy-100">
        <span class="font-black tracking-tight text-white italic">BitTech</span>
        <div class="flex items-center gap-3.5">
            <div class="flex items-center gap-1" title="Seats">
                <x-heroicon-o-user-group class="size-3.5 text-brand-300" />
                <dt class="sr-only">Seats</dt><dd>{{ $vehicle->seats }}</dd>
            </div>
            <div class="flex items-center gap-1" title="Transmission">
                <x-heroicon-o-cog-6-tooth class="size-3.5 text-brand-300" />
                <dt class="sr-only">Transmission</dt><dd>{{ $vehicle->transmission->getLabel() }}</dd>
            </div>
            <div class="flex items-center gap-1" title="Fuel">
                <x-heroicon-o-beaker class="size-3.5 text-brand-300" />
                <dt class="sr-only">Fuel</dt><dd>{{ $vehicle->fuel_type->getLabel() }}</dd>
            </div>
        </div>
    </dl>

    {{-- Name, price, actions --}}
    <div class="flex flex-1 flex-col px-5 pt-4 pb-5 text-center">
        <h3 class="text-lg font-extrabold text-navy-900">
            <a href="{{ $url }}" wire:navigate.hover class="hover:text-brand-600">{{ $vehicle->name }}</a>
        </h3>
        <p class="mt-0.5 text-xs text-ink-500">
            {{ $vehicle->year }}
            @if ($forRent)
                · {{ $vehicle->driver_required ? 'Rental with driver' : 'Self-drive or with driver' }}
            @endif
        </p>

        <p class="mt-3 text-navy-900">
            @if ($forRent)
                <span class="text-xs font-medium text-ink-500">From</span>
                <span class="text-xl font-extrabold">{{ \Illuminate\Support\Number::format((float) $vehicle->daily_rate) }}</span>
                <span class="text-xs font-semibold text-ink-500">ETB / day</span>
            @else
                <span class="text-xl font-extrabold">{{ etb($vehicle->sale_price) }}</span>
            @endif
        </p>

        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="{{ $url }}" wire:navigate.hover class="btn btn-primary btn-xs py-2.5">
                {{ $forRent ? 'Book Now' : 'Details' }}
            </a>
            @if ($wa)
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-outline btn-xs py-2.5">
                    <svg viewBox="0 0 24 24" class="size-3.5 shrink-0 text-[#1ebe5b]" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.2-1.36A9.9 9.9 0 1 0 12.04 2Zm5.8 14.1c-.25.7-1.44 1.33-2 1.41-.5.08-1.14.11-1.84-.12-.43-.13-.97-.31-1.67-.61-2.94-1.27-4.86-4.23-5-4.43-.15-.2-1.2-1.6-1.2-3.04s.76-2.16 1.03-2.46c.27-.3.59-.37.79-.37h.56c.18.01.42-.07.66.5.25.6.84 2.05.91 2.2.08.15.13.32.03.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.3.76 1.25 1.63 2.03 1.12 1 2.07 1.3 2.36 1.46.3.15.47.12.64-.07.18-.2.74-.86.94-1.16.2-.3.4-.25.66-.15.27.1 1.72.81 2.02.96.3.15.49.22.56.35.08.12.08.7-.17 1.4Z"/></svg>
                    WhatsApp
                </a>
            @else
                <a href="{{ tel_href(setting('phone')) }}" class="btn btn-outline btn-xs">Call</a>
            @endif
        </div>
    </div>
</article>
