@php
    $nav = [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'Vehicles', 'route' => 'vehicles.index', 'active' => 'vehicles.*'],
        ['label' => 'Services', 'route' => 'services'],
        ['label' => 'About', 'href' => route('home').'#about'],
        ['label' => 'Contact', 'route' => 'contact'],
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
    <div :class="scrolled || open ? 'bg-white/85 shadow-[0_1px_0_rgb(10_16_34/0.06)] backdrop-blur-xl' : 'bg-white/0'"
         class="transition-colors duration-300">
        <nav class="container-x flex h-[72px] items-center justify-between gap-6" aria-label="Main">
            <a href="{{ route('home') }}" wire:navigate class="shrink-0" aria-label="Bittech General Trading — home">
                <x-logo />
            </a>

            <ul class="hidden items-center gap-1 lg:flex">
                @foreach ($nav as $item)
                    @php $active = isset($item['route']) && request()->routeIs($item['active'] ?? $item['route']); @endphp
                    <li>
                        <a href="{{ $item['href'] ?? route($item['route']) }}" wire:navigate
                           @class([
                               'relative rounded-lg px-4 py-2 text-sm font-semibold transition',
                               'text-brand-700' => $active,
                               'text-ink-600 hover:text-ink-950' => ! $active,
                           ])
                           @if ($active) aria-current="page" @endif>
                            {{ $item['label'] }}
                            @if ($active)
                                <span class="absolute inset-x-4 -bottom-0.5 h-0.5 rounded-full bg-brand-600"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="hidden items-center gap-3 lg:flex">
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-ghost btn-sm">
                        <x-heroicon-o-phone class="size-4" />
                        {{ $phone }}
                    </a>
                @endif
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-sm">
                    Book a car
                    <x-heroicon-m-arrow-right class="size-4" />
                </a>
            </div>

            <button type="button" class="btn btn-ghost -mr-2 p-2.5 lg:hidden" @click="open = !open"
                    :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Toggle menu">
                <x-heroicon-o-bars-3 x-show="!open" class="size-6" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" />
            </button>
        </nav>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="open" x-cloak x-trap.noscroll="open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed inset-x-0 top-[72px] bottom-0 overflow-y-auto bg-white lg:hidden">
        <div class="container-x flex min-h-full flex-col pt-4 pb-10">
            <ul class="divide-y divide-ink-100">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ $item['href'] ?? route($item['route']) }}" wire:navigate @click="open = false"
                           class="flex items-center justify-between py-4 text-lg font-bold text-ink-900">
                            {{ $item['label'] }}
                            <x-heroicon-m-chevron-right class="size-5 text-ink-300" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-auto grid gap-3 pt-8">
                <a href="{{ route('vehicles.index') }}" wire:navigate @click="open = false" class="btn btn-primary btn-lg">Book a car</a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-light btn-lg">
                        <x-heroicon-o-phone class="size-5" /> Call {{ $phone }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</header>
