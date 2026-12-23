@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'canonical' => null,
    'noindex' => false,
    // A page on its own, without the website's header, footer and floating buttons (sign-in screens).
    'bare' => false,
])

@php
    $company = setting('company_name', config('app.name'));
    $pageTitle = $title ? $title.' | '.\App\Support\Brand::NAME : $company.' | Industry, Investment, Import & Car Rental';
    $metaDescription = $description ?: setting('hero_subtitle');
    $ogImage = $image ? url($image) : null; // share previews need the full address
    $theme = \App\Support\Theme\Theme::current();
    // The menus, sector buttons, slideshow and forms all wait for this one script (Livewire with Alpine).
    $livewireScript = str(\Livewire\Mechanisms\FrontendAssets\FrontendAssets::js([]))->match('/<script src="([^"]+)"/')->toString();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ str($metaDescription)->limit(160) }}">
    <link rel="canonical" href="{{ $canonical ?: url()->current() }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta name="theme-color" content="{{ $theme['brand'] }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $company }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ str($metaDescription)->limit(200) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    {{-- On a slow server the script at the end of the page would queue behind the photos, so ask for it first. --}}
    @if ($livewireScript)
        <link rel="preload" as="script" href="{{ $livewireScript }}" fetchpriority="high">
    @endif
    {{-- Until that script arrives: keep the header readable while scrolling, and remember the last button pressed. --}}
    <script>
        (() => {
            let pressed = null;
            const onScroll = () => document.querySelector('.site-header')?.classList.toggle('is-over',
                document.querySelector('.site-header').hasAttribute('data-over') && window.scrollY <= 8);
            const onClick = (event) => { pressed = event.target.closest?.('button[type="button"]') || pressed; };
            window.addEventListener('scroll', onScroll, { passive: true });
            document.addEventListener('click', onClick, true);
            document.addEventListener('alpine:initialized', () => {
                window.removeEventListener('scroll', onScroll);
                document.removeEventListener('click', onClick, true);
                if (pressed?.isConnected) pressed.click();
            }, { once: true });
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js', ...\App\Support\Theme\Theme::fontEntries()])
    {{-- Website → Appearance. Values are whitelisted in Theme::sanitize(), so this is safe to print raw. --}}
    <style id="theme-vars">{!! \App\Support\Theme\Theme::css() !!}</style>
    @if (\App\Support\Theme\Theme::isPreview())
        <meta name="robots" content="noindex, nofollow">
        {{-- Live preview inside Appearance: the editor posts new colours/fonts here without reloading. --}}
        <script>
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin || event.data?.type !== 'bittech:theme') return;
                document.getElementById('theme-vars').textContent = String(event.data.css || '');
                // Font stylesheets come from this site, or from the Vite dev server while developing.
                const fontOrigins = [window.location.origin, @js(\Illuminate\Support\Facades\Vite::isRunningHot() ? rtrim((string) file_get_contents(\Illuminate\Support\Facades\Vite::hotFile())) : null)].filter(Boolean);
                for (const href of event.data.fonts || []) {
                    if (typeof href !== 'string' || !href.startsWith('/') && !fontOrigins.some((origin) => href.startsWith(origin + '/'))) continue;
                    if (document.querySelector(`link[data-theme-font="${CSS.escape(href)}"]`)) continue;
                    const link = Object.assign(document.createElement('link'), { rel: 'stylesheet', href });
                    link.dataset.themeFont = href;
                    document.head.appendChild(link);
                }
            });
            // Keep previewing while clicking around inside the frame.
            const keepPreview = (event) => {
                const a = event.target.closest?.('a[href]');
                if (!a || a.origin !== window.location.origin || a.target) return;
                const url = new URL(a.href);
                url.searchParams.set('theme-preview', '1');
                a.href = url.toString();
            };
            // Before Livewire's wire:navigate.hover reads the link (it starts when the pointer rests on it).
            ['pointerover', 'pointerdown', 'mousedown', 'click'].forEach((type) => document.addEventListener(type, keepPreview, true));
            window.parent?.postMessage({ type: 'bittech:preview-ready', path: window.location.pathname }, window.location.origin);
        </script>
    @endif
    {{ $head ?? '' }}
    {{-- Always load Livewire (and with it Alpine): it only injects itself on pages with a Livewire component,
         and the header menus, hero slideshow and other interactive parts need Alpine on every page. --}}
    @livewireStyles
</head>
<body class="min-h-dvh bg-white">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lift">
        Skip to content
    </a>

    @unless ($bare)
        @include('partials.header')
    @endunless

    <main id="main">
        {{ $slot }}
    </main>

    @unless ($bare)
        @include('partials.footer')

        @include('partials.mobile-nav')
    @endunless

    @if (! $bare && ($wa = whatsapp_url('Hello Bittech, I would like to know more about your services.')))
        <a href="{{ $wa }}" target="_blank" rel="noopener"
           class="whatsapp-float group fixed right-4 bottom-4 z-40 flex size-12 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lift transition hover:scale-105 active:scale-95 sm:right-6 sm:bottom-6 sm:size-14"
           aria-label="Chat with us on WhatsApp">
            <span class="absolute inset-0 animate-ping rounded-full bg-[#25D366] opacity-30 [animation-duration:2.5s]"></span>
            <svg viewBox="0 0 24 24" class="relative size-6 sm:size-7" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.28-.1-.48-.15-.68.15-.2.3-.78.97-.95 1.17-.18.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.38-.03-.53-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.18-1.41-.07-.13-.27-.2-.57-.35ZM12.04 21.8h-.01a9.8 9.8 0 0 1-5-1.37l-.36-.21-3.72.97 1-3.62-.24-.37a9.8 9.8 0 0 1-1.5-5.22c0-5.42 4.41-9.83 9.84-9.83a9.77 9.77 0 0 1 9.82 9.84c0 5.42-4.41 9.82-9.83 9.82Zm8.37-18.2A11.76 11.76 0 0 0 12.04.13C5.5.13.18 5.45.18 11.99c0 2.09.55 4.13 1.59 5.93L.08 24l6.23-1.63a11.82 11.82 0 0 0 5.73 1.46h.01c6.54 0 11.86-5.32 11.86-11.86 0-3.17-1.24-6.15-3.48-8.39Z"/></svg>
        </a>
    @endif

    @livewireScripts
</body>
</html>
