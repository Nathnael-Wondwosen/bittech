@php
    $isSale = request()->routeIs('vehicles.index') && request('listing') === 'sale';
    $nav = [
        ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'About Us', 'href' => route('home').'#about', 'active' => false],
        ['label' => 'Car Rental', 'href' => route('vehicles.index'), 'active' => request()->routeIs('vehicles.*') && ! $isSale],
        ['label' => 'Cars for Sale', 'href' => route('vehicles.index', ['listing' => 'sale']), 'active' => $isSale],
        ['label' => 'Services', 'href' => route('services'), 'active' => request()->routeIs('services')],
        ['label' => 'Contact Us', 'href' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
    $phone = setting('phone');
@endphp

<header
    x-data="{ open: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 8"
    @scroll.window="scrolled = window.scrollY > 8"
    @keydown.escape.window="open = false"
    class="sticky top-0 z-50"
>
    <div :class="scrolled || open ? 'shadow-[0_8px_24px_-16px_rgb(15_27_56/0.35)]' : ''"
         class="bg-white transition-shadow duration-300">
        <nav class="container-x flex h-[76px] items-center justify-between gap-6" aria-label="Main">
            <a href="{{ route('home') }}" wire:navigate class="shrink-0" aria-label="BitTech Trading P.L.C. — home">
                <x-logo />
            </a>

            <ul class="hidden items-center gap-0.5 lg:flex">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ $item['href'] }}" wire:navigate
                           @class([
                               'rounded-full px-3.5 py-2 text-[13.5px] font-semibold transition xl:px-4',
                               'text-brand-600' => $item['active'],
                               'text-navy-900 hover:text-brand-600' => ! $item['active'],
                           ])
                           @if ($item['active']) aria-current="page" @endif>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="hidden items-center gap-2 lg:flex">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="flex size-10 items-center justify-center rounded-full text-navy-900 transition hover:bg-navy-50 hover:text-brand-600" aria-label="Search vehicles">
                    <x-heroicon-o-magnifying-glass class="size-5" />
                </a>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-sm">
                    Book Now
                </a>
            </div>

            <div class="flex items-center gap-1 lg:hidden">
                <a href="{{ route('vehicles.index') }}" wire:navigate class="flex size-10 items-center justify-center rounded-full text-navy-900" aria-label="Search vehicles">
                    <x-heroicon-o-magnifying-glass class="size-5" />
                </a>
                <button type="button" class="flex size-10 items-center justify-center rounded-full text-navy-900 hover:bg-navy-50" @click="open = !open"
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
                    <li>
                        <a href="{{ $item['href'] }}" wire:navigate @click="open = false"
                           @class(['flex items-center justify-between py-4 text-lg font-bold', 'text-brand-600' => $item['active'], 'text-navy-900' => ! $item['active']])>
                            {{ $item['label'] }}
                            <x-heroicon-m-chevron-right class="size-5 text-ink-300" />
                        </a>
                    </li>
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
