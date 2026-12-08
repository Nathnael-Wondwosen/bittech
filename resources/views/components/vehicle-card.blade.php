{{--
    Vehicle card.
    $available: true/false when the visitor searched for dates (computed availability), null otherwise (uses status).
    $dates: ['from' => ..., 'to' => ...] passed through to the details page so the booking form is pre-filled.
--}}
@props(['vehicle', 'available' => null, 'dates' => []])

@php
    /** @var \App\Models\Vehicle $vehicle */
    $media = $vehicle->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $forRent = $vehicle->listing_type->isForRent();
    $url = route('vehicles.show', array_filter(['vehicle' => $vehicle, 'from' => $dates['from'] ?? null, 'to' => $dates['to'] ?? null]));

    [$badgeText, $badgeClass] = match (true) {
        ! $forRent => ['For sale', 'bg-amber-100 text-amber-800'],
        $available === true => ['Available for your dates', 'bg-emerald-50 text-emerald-700'],
        $available === false => ['Booked for your dates', 'bg-ink-100 text-ink-600'],
        $vehicle->status === \App\Enums\VehicleStatus::Rented => ['Currently rented', 'bg-amber-50 text-amber-700'],
        default => ['Available', 'bg-emerald-50 text-emerald-700'],
    };
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-ink-100 shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift']) }}>
    <div class="relative aspect-[3/2] overflow-hidden bg-gradient-to-br from-ink-50 via-white to-brand-50">
        @if ($media)
            <img src="{{ $media->getUrl('card') }}"
                 srcset="{{ $media->getUrl('thumb') }} 480w, {{ $media->getUrl('card') }} 800w"
                 sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw"
                 width="800" height="533" loading="lazy" decoding="async"
                 alt="{{ $vehicle->full_name }}"
                 class="size-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center p-8">
                <x-vehicle-illustration :category="$vehicle->category" class="w-[85%] transition duration-700 group-hover:scale-105" />
            </div>
        @endif

        <div class="absolute inset-x-4 top-4 flex items-start justify-between gap-2">
            <span class="chip bg-white/90 text-ink-800 shadow-sm backdrop-blur">{{ $vehicle->category?->name }}</span>
            <span class="chip {{ $badgeClass }} shadow-sm">
                @if ($available !== false && $forRent)
                    <span class="size-1.5 rounded-full bg-current"></span>
                @endif
                {{ $badgeText }}
            </span>
        </div>
    </div>

    <div class="flex flex-1 flex-col p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="truncate text-lg font-bold text-ink-950">
                    <a href="{{ $url }}" wire:navigate class="after:absolute after:inset-0 focus:outline-none">
                        {{ $vehicle->name }}
                    </a>
                </h3>
                <p class="text-sm text-ink-500">{{ $vehicle->year }}{{ $vehicle->color ? ' · '.$vehicle->color : '' }}</p>
            </div>
        </div>

        <dl class="mt-4 grid grid-cols-3 gap-2 text-xs font-medium text-ink-600">
            <div class="flex items-center gap-1.5 rounded-xl bg-ink-50 px-2.5 py-2">
                <x-heroicon-o-user-group class="size-4 shrink-0 text-ink-400" />
                <dt class="sr-only">Seats</dt><dd>{{ $vehicle->seats }} seats</dd>
            </div>
            <div class="flex items-center gap-1.5 rounded-xl bg-ink-50 px-2.5 py-2">
                <x-heroicon-o-cog-6-tooth class="size-4 shrink-0 text-ink-400" />
                <dt class="sr-only">Transmission</dt><dd>{{ $vehicle->transmission->getLabel() }}</dd>
            </div>
            <div class="flex items-center gap-1.5 rounded-xl bg-ink-50 px-2.5 py-2">
                <x-heroicon-o-beaker class="size-4 shrink-0 text-ink-400" />
                <dt class="sr-only">Fuel</dt><dd>{{ $vehicle->fuel_type->getLabel() }}</dd>
            </div>
        </dl>

        <div class="mt-5 flex items-end justify-between gap-3 border-t border-dashed border-ink-200 pt-5">
            <div>
                @if ($forRent)
                    <p class="text-xs font-medium text-ink-500">Daily rate</p>
                    <p class="text-xl font-extrabold text-ink-950">
                        {{ \Illuminate\Support\Number::format((float) $vehicle->daily_rate) }}
                        <span class="text-sm font-semibold text-ink-500">ETB/day</span>
                    </p>
                @else
                    <p class="text-xs font-medium text-ink-500">Price</p>
                    <p class="text-xl font-extrabold text-ink-950">{{ etb($vehicle->sale_price) }}</p>
                @endif
            </div>
            <span class="relative z-10 btn btn-sm {{ $forRent ? 'btn-primary' : 'btn-dark' }} pointer-events-none">
                {{ $forRent ? 'Book now' : 'Inquire' }}
                <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-0.5" />
            </span>
        </div>
    </div>
</article>
