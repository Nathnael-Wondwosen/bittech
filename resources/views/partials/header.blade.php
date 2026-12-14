@php
    $isSale = request()->routeIs('vehicles.index') && request('listing') === 'sale';
    $nav = [
        ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'About Us', 'href' => route('about'), 'active' => request()->routeIs('about')],
        ['label' => 'Car Rental', 'href' => route('vehicles.index'), 'active' => (request()->routeIs('vehicles.*') && ! $isSale) || request()->routeIs('rates', 'how-to-rent', 'chauffeur', 'corporate', 'booking.lookup'),
            'children' => [
                ['label' => 'All rental cars', 'text' => 'Browse the fleet and book', 'icon' => 'heroicon-o-squares-2x2', 'href' => route('vehicles.index')],
                ['label' => 'Rates & pricing', 'text' => 'Daily, weekly and monthly prices', 'icon' => 'heroicon-o-tag', 'href' => route('rates')],
                ['label' => 'How to rent', 'text' => 'Steps, documents and rules', 'icon' => 'heroicon-o-clipboard-document-check', 'href' => route('how-to-rent')],
                ['label' => 'Chauffeur & airport', 'text' => 'Cars with driver, Bole transfers', 'icon' => 'heroicon-o-paper-airplane', 'href' => route('chauffeur')],
                ['label' => 'Corporate rental', 'text' => 'Long-term and fleet contracts', 'icon' => 'heroicon-o-building-office-2', 'href' => route('corporate')],
                ['label' => 'Check my booking', 'text' => 'See your booking status', 'icon' => 'heroicon-o-magnifying-glass-circle', 'href' => route('booking.lookup')],
            ]],
        ['label' => 'Cars for Sale', 'href' => route('vehicles.index', ['listing' => 'sale']), 'active' => $isSale],
        ['label' => 'Services', 'href' => route('services'), 'active' => request()->routeIs('services')],
        ['label' => 'Contact Us', 'href' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
    $phone = setting('phone');
    // Homepage photo heroes can have the header float, see-through, over the photo (Website → Appearance).
    $over = request()->routeIs('home') && \App\Support\Theme\Theme::headerOverHero();
@endphp

<header
    x-data="{ open: false, scrolled: false, over: @js($over) }"
    x-init="scrolled = window.scrollY > 8"
    @scroll.window="scrolled = window.scrollY > 8"
    @keydown.escape.window="open = false"
    @class(['site-header sticky top-0 z-50', 'is-over -mb-[76px]' => $over])
    :class="{ 'is-over': over && ! scrolled && ! open }"
>
    <div :class="scrolled || open ? 'shadow-[0_8px_24px_-16px_rgb(15_27_56/0.35)]' : ''"
         class="site-header-bar bg-white transition-[background-color,box-shadow] duration-300">
        <nav class="container-x flex h-[76px] items-center justify-between gap-6" aria-label="Main">
            <a href="{{ route('home') }}" wire:navigate class="shrink-0" aria-label="BitTech Trading P.L.C. — home">
                <x-logo />
            </a>

            <ul class="hidden items-center gap-0.5 lg:flex">
                @foreach ($nav as $item)
                    @if (! empty($item['children']))
                        <li class="relative" x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false" @keydown.escape="sub = false">
                            <button type="button" @click="sub = !sub" :aria-expanded="sub.toString()" aria-haspopup="true"
                                    @class([
                                        'inline-flex items-center gap-1 rounded-full px-3.5 py-2 text-[13.5px] font-semibold transition xl:px-4',
                                        'nav-active text-brand-600' => $item['active'],
                                        'nav-ink text-navy-900 hover:text-brand-600' => ! $item['active'],
                                    ])>
                                {{ $item['label'] }}
                                <x-heroicon-m-chevron-down class="size-4 transition duration-200" ::class="sub && 'rotate-180'" />
                            </button>
                            <div x-show="sub" x-cloak @click.outside="sub = false"
                                 x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1"
                                 x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 translate-y-1"
                                 class="absolute top-full left-1/2 z-50 w-[560px] -translate-x-1/2 pt-3">
                                <div class="grid grid-cols-2 gap-1 rounded-3xl bg-white p-3 shadow-[0_30px_60px_-20px_rgb(15_27_56/0.35)] ring-1 ring-navy-100">
                                    @foreach ($item['children'] as $child)
                                        <a href="{{ $child['href'] }}" wire:navigate class="group flex items-start gap-3 rounded-2xl p-3 transition hover:bg-navy-50">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                                <x-dynamic-component :component="$child['icon']" class="size-5" />
                                            </span>
                                            <span>
                                                <span class="block text-sm font-bold text-navy-900">{{ $child['label'] }}</span>
                                                <span class="block text-xs text-ink-500">{{ $child['text'] }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </li>
                    @else
                        <li>
                            <a href="{{ $item['href'] }}" wire:navigate
                               @class([
                                   'rounded-full px-3.5 py-2 text-[13.5px] font-semibold transition xl:px-4',
                                   'nav-active text-brand-600' => $item['active'],
                                   'nav-ink text-navy-900 hover:text-brand-600' => ! $item['active'],
                               ])
                               @if ($item['active']) aria-current="page" @endif>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>

            <div class="hidden items-center gap-2 lg:flex">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="nav-ink flex size-10 items-center justify-center rounded-full text-navy-900 transition hover:bg-navy-50 hover:text-brand-600" aria-label="Search vehicles">
                    <x-heroicon-o-magnifying-glass class="size-5" />
                </a>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-sm">
                    Book Now
                </a>
            </div>

            <div class="flex items-center gap-1 lg:hidden">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="nav-ink flex size-10 items-center justify-center rounded-full text-navy-900" aria-label="Search vehicles">
                    <x-heroicon-o-magnifying-glass class="size-5" />
                </a>
                <button type="button" class="nav-ink flex size-10 items-center justify-center rounded-full text-navy-900 hover:bg-navy-50" @click="open = !open"
                        :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Toggle menu">
                    <x-heroicon-o-bars-3 x-show="!open" class="size-6" />
                    <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" />
                </button>
            </div>
        </nav>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="open" x-cloak x-trap.noscroll="open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed inset-x-0 top-[76px] bottom-0 overflow-y-auto bg-white lg:hidden">
        <div class="container-x flex min-h-full flex-col pt-2 pb-10">
            <ul class="divide-y divide-ink-100">
                @foreach ($nav as $item)
                    @if (! empty($item['children']))
                        <li x-data="{ sub: {{ $item['active'] ? 'true' : 'false' }} }">
                            <button type="button" @click="sub = !sub" :aria-expanded="sub.toString()"
                                    @class(['flex w-full items-center justify-between py-4 text-lg font-bold', 'text-brand-600' => $item['active'], 'text-navy-900' => ! $item['active']])>
                                {{ $item['label'] }}
                                <x-heroicon-m-chevron-down class="size-5 text-ink-300 transition" ::class="sub && 'rotate-180'" />
                            </button>
                            <ul x-show="sub" x-collapse class="mb-3 grid gap-1 rounded-2xl bg-navy-50/70 p-2">
                                @foreach ($item['children'] as $child)
                                    <li>
                                        <a href="{{ $child['href'] }}" wire:navigate @click="open = false" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] font-semibold text-navy-900 hover:bg-white">
                                            <x-dynamic-component :component="$child['icon']" class="size-5 text-brand-600" />{{ $child['label'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li>
                            <a href="{{ $item['href'] }}" wire:navigate @click="open = false"
                               @class(['flex items-center justify-between py-4 text-lg font-bold', 'text-brand-600' => $item['active'], 'text-navy-900' => ! $item['active']])>
                                {{ $item['label'] }}
                                <x-heroicon-m-chevron-right class="size-5 text-ink-300" />
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
            <div class="mt-auto grid gap-3 pt-8">
                <a href="{{ route('vehicles.index') }}" wire:navigate @click="open = false" class="btn btn-primary btn-lg">Book Now</a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-outline btn-lg">
                        <x-heroicon-o-phone class="size-5" /> Call {{ $phone }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</header>
