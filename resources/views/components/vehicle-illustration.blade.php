{{-- Clean vector car shown when a vehicle has no photo yet. Body shape adapts to the category. --}}
@props(['category' => null])

@php
    $slug = $category instanceof \App\Models\VehicleCategory ? $category->slug : (string) $category;
    $id = 'vi'.substr(md5(uniqid('', true)), 0, 6);

    $body = match ($slug) {
        'sedan' => 'M24 134v-14c0-8 6-13 14-14l58-8 40-28c8-6 16-8 26-8h86c12 0 22 4 30 12l30 26 38 6c12 2 20 10 20 22v6c0 5-3 8-8 8h-28a36 36 0 0 0-70 0H138a36 36 0 0 0-70 0H32c-5 0-8-3-8-8Z',
        'pickup' => 'M22 134v-22c0-8 5-12 12-13l70-5 28-34c5-6 12-9 20-9h62c10 0 16 4 18 12l10 31h120c8 0 12 5 12 12v28c0 5-3 8-8 8h-24a36 36 0 0 0-70 0H138a36 36 0 0 0-70 0H30c-5 0-8-3-8-8Z',
        'commercial' => 'M20 134V60c0-14 9-24 24-24h250c16 0 28 6 36 18l40 46c6 7 8 14 8 22v12c0 5-3 8-8 8h-24a36 36 0 0 0-70 0H136a36 36 0 0 0-70 0H28c-5 0-8-3-8-8Z',
        default => 'M24 134v-20c0-9 6-15 15-16l55-7 34-34c7-7 15-10 25-10h112c11 0 19 4 25 12l28 34 38 6c10 2 18 10 18 21v14c0 5-3 8-8 8h-28a36 36 0 0 0-70 0H138a36 36 0 0 0-70 0H32c-5 0-8-3-8-8Z',
    };
    $windows = match ($slug) {
        'sedan' => ['M108 100l34-24c6-4 12-6 19-6h40v30h-93Z', 'M209 70h50c9 0 16 3 22 9l20 21h-92V70Z'],
        'pickup' => ['M118 96l26-30c3-4 8-6 13-6h37v36h-76Z', 'M202 60h22c5 0 8 2 9 6l9 30h-40V60Z'],
        'commercial' => ['M60 52h60v40H60z', 'M132 52h60v40h-60z', 'M204 52h62v40h-62z', 'M278 52h18c9 0 16 4 22 11l26 29h-66V52Z'],
        default => ['M106 96l28-28c5-5 11-7 18-7h50v35h-96Z', 'M210 61h52c8 0 14 3 18 8l22 27h-92V61Z'],
    };
    // Wheel centres match the wheel arches cut into each body path above.
    $wheels = match ($slug) {
        'sedan' => [103, 295],
        'pickup' => [103, 307],
        'commercial' => [101, 311],
        default => [103, 303],
    };
@endphp

<svg viewBox="0 0 420 190" {{ $attributes->merge(['class' => 'h-auto w-full']) }} role="img" aria-label="Vehicle illustration">
    <defs>
        {{-- Pearl-white body, like the white fleet cars in the brand imagery --}}
        <linearGradient id="{{ $id }}-b" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#ffffff" />
            <stop offset=".55" stop-color="#eef1f6" />
            <stop offset="1" stop-color="#c3cad6" />
        </linearGradient>
        <linearGradient id="{{ $id }}-w" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#3b4866" />
            <stop offset="1" stop-color="#141c30" />
        </linearGradient>
    </defs>
    <ellipse cx="210" cy="172" rx="182" ry="11" fill="#0f1b38" opacity=".22" />
    <path d="{{ $body }}" fill="url(#{{ $id }}-b)" stroke="#9aa4b6" stroke-width="2" />
    <path d="M40 118h340" stroke="#cdd3dd" stroke-width="2" opacity=".8" />
    @foreach ($windows as $w)
        <path d="{{ $w }}" fill="url(#{{ $id }}-w)" opacity=".95" />
    @endforeach
    {{-- head- and tail-lights --}}
    <rect x="372" y="108" width="16" height="7" rx="3.5" fill="#f8d77a" />
    <rect x="28" y="108" width="12" height="7" rx="3.5" fill="#e31e24" />
    @foreach ($wheels as $cx)
        <circle cx="{{ $cx }}" cy="142" r="28" fill="#141c30" />
        <circle cx="{{ $cx }}" cy="142" r="16" fill="#d5dae3" />
        <circle cx="{{ $cx }}" cy="142" r="6" fill="#56627c" />
    @endforeach
</svg>
