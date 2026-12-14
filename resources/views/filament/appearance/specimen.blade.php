{{-- Appearance → Typography: a type specimen using exactly the values the website will get. --}}
@php
    use App\Support\Theme\Theme;
    use App\Support\Theme\ThemeOptions;

    $t = $theme;
    $navy = Theme::palette('navy', $t['navy']);
    $ink = Theme::neutralPalette($t['neutral']);
    $scale = ThemeOptions::HEADING_SCALE[$t['headingScale']][1];
    $size = (float) rtrim(ThemeOptions::TEXT_SIZE[$t['textSize']][1], '%') / 100;  // html font-size
    $tracking = ThemeOptions::HEADING_TRACKING[$t['headingTracking']][1];
    [, , $leading, $relaxed] = ThemeOptions::BODY_LEADING[$t['bodyLeading']];
    $heading = ThemeOptions::fontStack($t['headingFont']);
    $body = ThemeOptions::fontStack($t['bodyFont']);
    $rem = fn (float $r) => round($r * $size, 3).'rem';

    // Same steps the website uses for a page heading, a section heading and a card title.
    $steps = [
        ['H1', ThemeOptions::HEADING_SIZES['4xl'] * $scale, 'Rent a car in Addis Ababa'],
        ['H2', ThemeOptions::HEADING_SIZES['3xl'] * $scale, 'Why travel with BitTech'],
        ['H3', 1.25, 'Airport transfers, day or night'],
    ];
@endphp

<div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50 px-4 py-2 text-[11px] font-medium text-gray-500">
        <span>Type specimen</span>
        <span class="truncate pl-3">{{ ThemeOptions::FONTS[$t['headingFont']][0] }} {{ $t['headingWeight'] }} / {{ ThemeOptions::FONTS[$t['bodyFont']][0] }}</span>
    </div>

    <div class="space-y-4 p-5 sm:p-6" style="font-family: {{ $body }}; color: {{ $ink[800] }}">
        <span class="inline-flex items-center gap-2 px-3 py-1 text-[11px] font-bold tracking-[0.14em] uppercase"
              style="background: {{ $t['brand'] }}; color: {{ Theme::onBrand($t) }}; border-radius: 9999px">Self-drive & chauffeur</span>

        @foreach ($steps as [$tag, $size_rem, $text])
            <div class="flex items-baseline gap-3">
                <span class="w-6 shrink-0 font-mono text-[10px] text-gray-400">{{ $tag }}</span>
                <div class="min-w-0"
                     style="font-family: {{ $heading }}; font-weight: {{ $t['headingWeight'] }}; letter-spacing: {{ $tracking }}; font-size: {{ $rem($size_rem) }}; line-height: 1.12; color: {{ $navy[900] }}">
                    {{ $text }}
                </div>
            </div>
        @endforeach

        <div class="flex gap-3">
            <span class="w-6 shrink-0 font-mono text-[10px] text-gray-400">P</span>
            <p style="font-size: {{ $rem(1) }}; line-height: {{ $relaxed }}; color: {{ $ink[600] }}">
                Clean, well-kept cars for business, family trips and long journeys across Ethiopia.
                Book online in minutes and pay when you pick up. Weekly and monthly rates are applied automatically.
            </p>
        </div>

        <div class="flex gap-3">
            <span class="w-6 shrink-0 font-mono text-[10px] text-gray-400">Sm</span>
            <p style="font-size: {{ $rem(0.875) }}; line-height: {{ $leading }}; color: {{ $ink[500] }}">
                Free cancellation up to 24 hours before pickup · Full insurance · 24/7 roadside help
            </p>
        </div>

        <div class="flex flex-wrap gap-2 pt-1 pl-9">
            <span class="inline-flex items-center px-4 py-2 font-semibold shadow-sm"
                  style="font-size: {{ $rem(0.875) }}; background: {{ $t['brand'] }}; color: {{ Theme::onBrand($t) }}; border-radius: {{ ThemeOptions::BUTTON_SHAPE[$t['buttonShape']][1] }}">Book a car →</span>
            <span class="inline-flex items-center px-4 py-2 font-semibold"
                  style="font-size: {{ $rem(0.875) }}; color: {{ $navy[800] }}; box-shadow: inset 0 0 0 1.5px {{ $navy[200] }}; border-radius: {{ ThemeOptions::BUTTON_SHAPE[$t['buttonShape']][1] }}">View fleet</span>
            <span class="font-script self-center text-xl font-bold" style="font-family: 'Dancing Script Variable', cursive; color: {{ $t['brand'] }}">Drive with confidence</span>
        </div>
    </div>
</div>
