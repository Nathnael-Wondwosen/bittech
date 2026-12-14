{{-- Appearance → Shape: buttons and a vehicle card with the chosen corners. --}}
@php
    use App\Support\Theme\Theme;
    use App\Support\Theme\ThemeOptions;

    $t = $theme;
    $navy = Theme::palette('navy', $t['navy']);
    $ink = Theme::neutralPalette($t['neutral']);
    $btn = ThemeOptions::BUTTON_SHAPE[$t['buttonShape']][1];
    $k = ThemeOptions::CORNER_STYLE[$t['cornerStyle']][1];
    $card = round(1.5 * $k, 3).'rem';   // rounded-3xl
    $image = round(1 * $k, 3).'rem';    // rounded-2xl
@endphp

<div class="grid gap-4 rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 sm:grid-cols-[1fr_1.1fr] dark:bg-white/5 dark:ring-white/10"
     style="font-family: {{ ThemeOptions::fontStack($t['bodyFont']) }}">
    <div class="flex flex-col justify-center gap-2.5">
        <span class="text-[11px] font-medium text-gray-500">Buttons</span>
        <span class="inline-flex w-fit items-center px-4 py-2 text-sm font-semibold shadow-sm"
              style="background: {{ $t['brand'] }}; color: {{ Theme::onBrand($t) }}; border-radius: {{ $btn }}">Book now</span>
        <span class="inline-flex w-fit items-center px-4 py-2 text-sm font-semibold text-white"
              style="background: {{ $navy[800] }}; border-radius: {{ $btn }}">Call us</span>
        <span class="inline-flex w-fit items-center bg-white px-4 py-2 text-sm font-semibold"
              style="color: {{ $navy[800] }}; box-shadow: inset 0 0 0 1.5px {{ $navy[200] }}; border-radius: {{ $btn }}">View details</span>
    </div>

    <div class="bg-white p-2.5 shadow-sm ring-1 ring-gray-950/5" style="border-radius: {{ $card }}">
        <div class="aspect-[16/10]" style="border-radius: {{ $image }}; background: linear-gradient(135deg, {{ $navy[100] }}, {{ $navy[300] }})">
            <div class="flex size-full items-end p-2">
                <span class="px-2 py-0.5 text-[10px] font-bold"
                      style="background: {{ $t['brand'] }}; color: {{ Theme::onBrand($t) }}; border-radius: {{ $btn }}">SUV</span>
            </div>
        </div>
        <div class="px-1.5 pt-2.5 pb-1">
            <div class="text-sm" style="font-family: {{ ThemeOptions::fontStack($t['headingFont']) }}; font-weight: {{ $t['headingWeight'] }}; color: {{ $navy[900] }}">Toyota Land Cruiser</div>
            <div class="mt-0.5 flex items-center justify-between text-xs" style="color: {{ $ink[500] }}">
                <span>7 seats · Automatic</span>
                <span class="font-bold" style="color: {{ $t['brand'] }}">ETB 9,500/day</span>
            </div>
        </div>
    </div>
</div>
