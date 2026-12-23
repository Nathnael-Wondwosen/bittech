{{--
    Bit Tech Business logo: vector redraw of the supplied artwork (resources/brand/README.md).
    The letter shapes are in public/images/brand/logo-parts.svg, which the browser downloads once: written into
    every page twice (header and footer) they made each page much bigger. <use> keeps the colours changeable,
    so "Bit Tech" still follows its background:
      - brand blue on light backgrounds;
      - white inside a dark area: the website header while it floats over the hero photo (.is-over),
        the footer, the admin sidebar and admin dark mode; or always with :on-dark="true".
    "Business" stays orange and the dot red on every background.

    The tagline "Bittech General Trading PLC" sits under the wordmark, in the same colour as "Bit Tech".
    Leave it out with :tagline="false" where another label takes its place (the admin sidebar).

    Size it with a height class: the width follows, about 5.6 x the height with the tagline and
    7.4 x without. Without a class it uses the header size, about 200px wide on phones, 235px from sm
    and 265px from xl. Between 1024 and 1100px the full menu appears beside it, so it drops to 165px
    wide there to keep every menu item on one line.
--}}
@props(['onDark' => false, 'tagline' => true, 'inline' => false])

@php
    $label = $tagline ? 'Bit Tech Business, '.\App\Support\Brand::TAGLINE : 'Bit Tech Business';
    // Without the domain: a browser refuses <use> from another address (www or not, http or https).
    $parts = parse_url(asset('images/brand/logo-parts.svg'), PHP_URL_PATH).'?v=1';
    // Inline: the letters come with the page, so the name shows at once on a slow connection (used at the top of pages).
    $shapes = [];
    if ($inline) {
        preg_match_all('/id="(\w+)" d="([^"]+)"/', (string) file_get_contents(public_path('images/brand/logo-parts.svg')), $found);
        $shapes = array_combine($found[1], $found[2]);
    }
    $sized = ! $attributes->has('class');
    $inkClass = $onDark
        ? 'fill-white'
        : 'fill-[#0a5173] in-[.is-over]:fill-white in-[footer]:fill-white in-[.fi-main-sidebar]:fill-white in-[.dark]:fill-white';
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="{{ $tagline ? '-4 -712 7154 1279' : '-4 -712 7154 970' }}" role="img" aria-label="{{ $label }}"
     {{ $attributes->class([
         'block w-auto shrink-0 select-none',
         'h-9 sm:h-[2.625rem] lg:h-[1.85rem] min-[1100px]:h-[2.625rem] xl:h-[2.95rem]' => $sized && $tagline,
         'h-7 sm:h-8 lg:h-[1.4rem] min-[1100px]:h-8 xl:h-9' => $sized && ! $tagline,
     ]) }}>
    <title>{{ $label }}</title>
    <circle cx="314" cy="-59" r="314" fill="#fe1a14"/>
    @if ($shapes) <path d="{{ $shapes['ink'] }}" class="transition-[fill] duration-300 {{ $inkClass }}"/> @else <use href="{{ $parts }}#ink" class="transition-[fill] duration-300 {{ $inkClass }}"/> @endif
    @if ($shapes) <path d="{{ $shapes['business'] }}" fill="#f06815"/> @else <use href="{{ $parts }}#business" fill="#f06815"/> @endif
    @if ($tagline)
        @if ($shapes) <path d="{{ $shapes['tagline'] }}" class="transition-[fill] duration-300 {{ $inkClass }}"/> @else <use href="{{ $parts }}#tagline" class="transition-[fill] duration-300 {{ $inkClass }}"/> @endif
    @endif
</svg>
