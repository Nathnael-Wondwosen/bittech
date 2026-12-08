{{--
    BitTech Trading P.L.C. wordmark: white heavy italic type on the brand red, as on the company sign.
    Pure HTML/CSS (uses the site font), so it is crisp at any size and needs no image request.
    $compact: smaller version for tight spaces.
--}}
@props(['compact' => false])

<span {{ $attributes->merge(['class' => 'inline-flex select-none flex-col items-start justify-center rounded-lg bg-brand-600 shadow-[0_6px_16px_-8px_rgb(227_30_36/0.8)] '.($compact ? 'px-2.5 py-1.5' : 'px-3 py-1.5 sm:px-3.5 sm:py-2')]) }}>
    <span @class([
        'block font-black italic leading-[0.9] tracking-[-0.04em] text-white',
        'text-lg' => $compact,
        'text-[1.45rem] sm:text-[1.65rem]' => ! $compact,
    ])>BitTech</span>
    <span @class([
        'mt-0.5 block font-extrabold leading-none tracking-[0.06em] text-white',
        'text-[7.5px]' => $compact,
        'text-[8.5px] sm:text-[9.5px]' => ! $compact,
    ])>TRADING P.L.C</span>
</span>
