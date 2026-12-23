@php
    $sectors = \Illuminate\Support\Facades\Cache::remember('footer.services', 3600, fn () => \App\Models\Service::active()->get(['id', 'title', 'slug', 'icon']));
    $nav = [
        ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'About Us', 'href' => route('about'), 'active' => request()->routeIs('about')],
        ['label' => 'Services', 'href' => route('services'), 'active' => request()->routeIs('services', 'services.show'),
            'children' => [
                ...$sectors->map(fn ($s) => ['label' => $s->title, 'text' => 'Business sector', 'icon' => 'heroicon-o-arrow-right-circle', 'href' => route('services.show', $s)])->all(),
                ['label' => 'All services', 'text' => 'Everything we offer', 'icon' => 'heroicon-o-squares-2x2', 'href' => route('services')],
            ]],
        ['label' => 'Car Rental', 'href' => route('vehicles.index'), 'active' => request()->routeIs('vehicles.*') || request()->routeIs('rates', 'how-to-rent', 'chauffeur', 'corporate', 'booking.lookup'),
            'children' => [
                ['label' => 'All rental cars', 'text' => 'Browse the fleet and book', 'icon' => 'heroicon-o-squares-2x2', 'href' => route('vehicles.index')],
                ['label' => 'Rates & pricing', 'text' => 'Daily, weekly and monthly prices', 'icon' => 'heroicon-o-tag', 'href' => route('rates')],
                ['label' => 'How to rent', 'text' => 'Steps, documents and rules', 'icon' => 'heroicon-o-clipboard-document-check', 'href' => route('how-to-rent')],
                ['label' => 'Chauffeur & airport', 'text' => 'Cars with driver, Bole transfers', 'icon' => 'heroicon-o-paper-airplane', 'href' => route('chauffeur')],
                ['label' => 'Corporate rental', 'text' => 'Long-term and fleet contracts', 'icon' => 'heroicon-o-building-office-2', 'href' => route('corporate')],
                ['label' => 'Cars for sale', 'text' => 'Commercial and passenger vehicles', 'icon' => 'heroicon-o-banknotes', 'href' => route('vehicles.index', ['listing' => 'sale'])],
                ['label' => 'Check my booking', 'text' => 'See your booking status', 'icon' => 'heroicon-o-magnifying-glass-circle', 'href' => route('booking.lookup')],
            ]],
        ['label' => 'Contact', 'href' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
    $phone = setting('phone');
    $account = auth('customer')->check()
        ? ['label' => 'My account', 'href' => route('account.home')]
        : ['label' => 'Sign in', 'href' => route('account.login')];
    // Homepage photo heroes can have the header float, see-through, over the photo (Website → Appearance).
    $over = request()->routeIs('home') && \App\Support\Theme\Theme::headerOverHero();
@endphp

<header
    x-data="{ open: false, scrolled: false, over: @js($over) }"
    x-init="scrolled = window.scrollY > 8"
    @scroll.window="scrolled = window.scrollY > 8"
    @keydown.escape.window="open = false"
    @class(['site-header sticky top-0 z-50', 'is-over -mb-16 lg:-mb-[76px]' => $over])
    :class="{ 'is-over': over && ! scrolled && ! open }"
    @if ($over) data-over @endif
>
    <div :class="scrolled || open ? 'bg-white/95 backdrop-blur-xl shadow-[0_8px_24px_-16px_rgb(15_27_56/0.35)]' : 'bg-white'"
         class="site-header-bar transition-[background-color,box-shadow] duration-300">
        <nav class="container-x flex h-16 items-center justify-between gap-3 lg:h-[76px] lg:gap-6" aria-label="Main">
            {{-- On phones the logo takes the room the buttons leave (up to its full size), so the bar never
                 gets wider than the screen, even on 280px folding phones. --}}
            <div class="min-w-0 flex-1 md:flex-none">
                <a href="{{ route('home') }}" wire:navigate.hover class="block max-w-[12.75rem] sm:max-w-[14.75rem] md:max-w-none"
                   aria-label="{{ \App\Support\Brand::NAME }}, home">
                    <x-logo :inline="true" class="h-auto w-full md:h-[1.85rem] md:w-auto min-[1100px]:h-[2.625rem] xl:h-[2.95rem]" />
                </a>
            </div>

            {{-- The full menu starts at 768px, not 1024px: a laptop with Windows display scaling or browser zoom
                 (1366px at 150% is 911px) is still a desktop. Below 1024px the links sit closer together. --}}
            <ul class="hidden items-center gap-0.5 *:flex md:flex">
                @foreach ($nav as $item)
                    @if (! empty($item['children']))
                        <li class="relative" x-data="{ sub: false }" @pointerenter="if ($event.pointerType === 'mouse') sub = true" @pointerleave="if ($event.pointerType === 'mouse') sub = false" @keydown.escape="sub = false">
                            <button type="button" @click="sub = !sub" :aria-expanded="sub.toString()" aria-haspopup="true"
                                    @class([
                                        'inline-flex items-center gap-1 rounded-full px-2 py-2 text-[13px] font-semibold whitespace-nowrap transition lg:px-3.5 lg:text-[13.5px] xl:px-4',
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
                                        <a href="{{ $child['href'] }}" wire:navigate.hover class="group flex items-start gap-3 rounded-2xl p-3 transition hover:bg-navy-50">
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
                        {{-- Between 768 and 1024px there is no room for "Home"; the logo goes there. --}}
                        <li @class(['max-lg:hidden' => $item['label'] === 'Home'])>
                            <a href="{{ $item['href'] }}" wire:navigate.hover
                               @class([
                                   'inline-flex items-center rounded-full px-2 py-2 text-[13px] font-semibold whitespace-nowrap transition lg:px-3.5 lg:text-[13.5px] xl:px-4',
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

            <div class="hidden shrink-0 items-center gap-1 md:flex lg:gap-2">
                <a href="{{ $account['href'] }}" class="nav-ink inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-[13.5px] font-semibold whitespace-nowrap text-navy-900 hover:text-brand-600">
                    <x-heroicon-o-user-circle class="size-5" /> <span class="sr-only xl:not-sr-only">{{ $account['label'] }}</span>
                </a>
                <a href="{{ route('vehicles.index') }}" wire:navigate.hover class="btn btn-primary btn-sm">
                    <x-heroicon-o-key class="size-4" /> Book now
                </a>
            </div>

            <div class="-mr-2 flex shrink-0 items-center md:hidden">
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="nav-ink flex size-11 items-center justify-center rounded-full text-navy-900 transition active:scale-95 active:bg-navy-50" aria-label="Call {{ $phone }}">
                        <x-heroicon-o-phone class="size-5" />
                    </a>
                @endif
                <a href="{{ $account['href'] }}" class="nav-ink flex size-11 items-center justify-center rounded-full text-navy-900 transition active:scale-95 active:bg-navy-50" aria-label="{{ $account['label'] }}">
                    <x-heroicon-o-user-circle class="size-6" />
                </a>
                <button type="button" class="nav-ink flex size-11 items-center justify-center rounded-full text-navy-900 transition hover:bg-navy-50 active:scale-95" @click="open = !open"
                        :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Toggle menu">
                    <x-heroicon-o-bars-3 x-show="!open" class="size-6" />
                    <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" />
                </button>
            </div>
        </nav>
    </div>

    {{-- Mobile app drawer --}}
    <div id="mobile-menu" x-show="open" x-cloak x-trap.noscroll="open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed inset-x-0 top-16 bottom-0 overflow-y-auto bg-navy-50/40 backdrop-blur-xl md:hidden">
        <div class="min-h-full bg-white">
            <div class="container-x flex min-h-full flex-col pt-4 pb-28">
                {{-- Quick app action tiles --}}
                <div class="grid grid-cols-3 gap-2.5 pb-5">
                    <a href="{{ route('vehicles.index') }}" wire:navigate.hover @click="open = false"
                       class="flex flex-col items-center justify-center rounded-2xl bg-brand-50/70 px-2 py-3.5 text-center ring-1 ring-brand-100 transition active:scale-95">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm">
                            <x-heroicon-o-key class="size-4.5" />
                        </span>
                        <span class="mt-2 text-xs font-bold text-navy-900">Rent a Car</span>
                    </a>
                    <a href="{{ route('services') }}" wire:navigate.hover @click="open = false"
                       class="flex flex-col items-center justify-center rounded-2xl bg-navy-50/80 px-2 py-3.5 text-center ring-1 ring-navy-100 transition active:scale-95">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-navy-800 text-white shadow-sm">
                            <x-heroicon-o-squares-2x2 class="size-4.5" />
                        </span>
                        <span class="mt-2 text-xs font-bold text-navy-900">Services</span>
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate.hover @click="open = false"
                       class="flex flex-col items-center justify-center rounded-2xl bg-navy-50/80 px-2 py-3.5 text-center ring-1 ring-navy-100 transition active:scale-95">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-white text-brand-600 ring-1 ring-navy-100 shadow-sm">
                            <x-heroicon-o-lifebuoy class="size-4.5" />
                        </span>
                        <span class="mt-2 text-xs font-bold text-navy-900">Support</span>
                    </a>
                </div>

                <p class="mb-2 px-1 text-[11px] font-bold tracking-[0.16em] text-ink-400 uppercase">Explore</p>
                <ul class="divide-y divide-ink-100 rounded-2xl bg-white ring-1 ring-ink-100">
                    @foreach ($nav as $item)
                        @if (! empty($item['children']))
                            <li x-data="{ sub: {{ $item['active'] ? 'true' : 'false' }} }" class="px-4">
                                <button type="button" @click="sub = !sub" :aria-expanded="sub.toString()"
                                        @class(['flex w-full items-center justify-between py-3.5 text-[15px] font-bold', 'text-brand-600' => $item['active'], 'text-navy-900' => ! $item['active']])>
                                    {{ $item['label'] }}
                                    <x-heroicon-m-chevron-down class="size-5 text-ink-300 transition" ::class="sub && 'rotate-180'" />
                                </button>
                                <ul x-show="sub" x-collapse class="mb-3 grid gap-1 rounded-2xl bg-navy-50/70 p-2">
                                    @foreach ($item['children'] as $child)
                                        <li>
                                            <a href="{{ $child['href'] }}" wire:navigate.hover @click="open = false" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-navy-900 transition hover:bg-white active:scale-[0.99]">
                                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-brand-600 shadow-xs ring-1 ring-navy-100">
                                                    <x-dynamic-component :component="$child['icon']" class="size-4" />
                                                </span>
                                                <span>{{ $child['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li class="px-4">
                                <a href="{{ $item['href'] }}" wire:navigate.hover @click="open = false"
                                   @class(['flex items-center justify-between py-3.5 text-[15px] font-bold', 'text-brand-600' => $item['active'], 'text-navy-900' => ! $item['active']])>
                                    {{ $item['label'] }}
                                    <x-heroicon-m-chevron-right class="size-4 text-ink-300" />
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>

                <div class="mt-6 grid gap-2.5">
                    <a href="{{ $account['href'] }}" class="btn btn-navy btn-lg w-full"><x-heroicon-o-user-circle class="size-5" /> {{ $account['label'] }}</a>
                    <a href="{{ route('vehicles.index') }}" wire:navigate.hover @click="open = false" class="btn btn-primary btn-lg w-full"><x-heroicon-o-key class="size-5" /> Book now</a>
                    @if ($phone)
                        <a href="{{ tel_href($phone) }}" class="btn btn-outline btn-lg w-full">
                            <x-heroicon-o-phone class="size-5" /> Call {{ $phone }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>
