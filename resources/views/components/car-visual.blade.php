{{--
    Decorative car picture used by the home page sections.
    Priority: an image uploaded in Website settings ($image) → the vehicle's first photo → drawn cars.
    $pair: draw two overlapping cars (SUV in front of a minibus), as in the brand banners.
--}}
@props(['image' => null, 'vehicle' => null, 'pair' => false, 'category' => 'suv', 'eager' => false, 'alt' => 'BitTech rental cars', 'dark' => false])

@php
    $media = $image ? null : $vehicle?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
@endphp

<div {{ $attributes->class(['relative' => ! str_contains((string) $attributes->get('class'), 'absolute')]) }}>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $alt }}" class="relative w-full drop-shadow-[0_30px_30px_rgb(15_27_56/0.45)]"
             @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @elseif ($media)
        <img src="{{ $media->getUrl('large') }}" srcset="{{ $media->getUrl('card') }} 800w, {{ $media->getUrl('large') }} 1600w"
             sizes="(min-width: 1024px) 640px, 100vw" width="1600" height="1067"
             alt="{{ $vehicle->full_name }}"
             @class([
                 'relative aspect-[3/2] w-full rounded-[2rem] object-cover',
                 'shadow-[0_40px_80px_-20px_rgb(0_0_0/0.6)] ring-1 ring-white/15' => $dark,
                 'shadow-lift ring-4 ring-white/80' => ! $dark,
             ])
             @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @elseif ($pair)
        <div class="relative aspect-[16/10]">
            <x-vehicle-illustration category="commercial" class="absolute top-[6%] right-0 w-[78%] drop-shadow-[0_24px_24px_rgb(15_27_56/0.45)]" />
            <x-vehicle-illustration :category="$category" class="absolute bottom-0 left-0 w-[74%] drop-shadow-[0_30px_30px_rgb(15_27_56/0.5)]" />
        </div>
    @else
        <x-vehicle-illustration :category="$category" class="relative w-full drop-shadow-[0_26px_26px_rgb(15_27_56/0.4)]" />
    @endif
</div>
