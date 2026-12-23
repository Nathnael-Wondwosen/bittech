@php
    $isHome = request()->routeIs('home');
    $isServices = request()->routeIs('services', 'services.show');
    $isRent = request()->routeIs('vehicles.*', 'rates', 'how-to-rent', 'chauffeur', 'corporate');
    $isBookings = request()->routeIs('booking.*', 'account.*');
    $isSupport = request()->routeIs('contact');
@endphp

<nav class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-ink-100/90 bg-white/95 shadow-[0_-10px_30px_-15px_rgb(15_27_56/0.18)] backdrop-blur-xl md:hidden pb-[env(safe-area-inset-bottom)]"
     aria-label="Mobile navigation">
    <div class="mx-auto grid h-16 max-w-lg grid-cols-5 items-center px-1">
        <a href="{{ route('home') }}" wire:navigate.hover
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isHome,
               'text-ink-500 hover:text-navy-900' => ! $isHome,
           ])
           @if ($isHome) aria-current="page" @endif>
            @if ($isHome)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-home class="size-5.5 transition group-hover:scale-105" />
            <span>Home</span>
        </a>

        <a href="{{ route('services') }}" wire:navigate.hover
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isServices,
               'text-ink-500 hover:text-navy-900' => ! $isServices,
           ])
           @if ($isServices) aria-current="page" @endif>
            @if ($isServices)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-squares-2x2 class="size-5.5 transition group-hover:scale-105" />
            <span>Services</span>
        </a>

        <a href="{{ route('vehicles.index') }}" wire:navigate.hover
           class="group relative -mt-4 flex flex-col items-center justify-center transition active:scale-95"
           aria-label="Rent a car" @if ($isRent) aria-current="page" @endif>
            <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-600 text-on-brand shadow-glow ring-4 ring-white transition group-hover:bg-brand-700">
                <x-heroicon-o-key class="size-5.5" />
            </span>
            <span class="mt-0.5 text-[10.5px] font-bold text-navy-900">Rent</span>
        </a>

        <a href="{{ auth('customer')->check() ? route('account.home') : route('account.register') }}" wire:navigate.hover
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isBookings,
               'text-ink-500 hover:text-navy-900' => ! $isBookings,
           ])
           @if ($isBookings) aria-current="page" @endif>
            @if ($isBookings)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-clipboard-document-check class="size-5.5 transition group-hover:scale-105" />
            <span>Bookings</span>
        </a>

        <a href="{{ route('contact') }}" wire:navigate.hover
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isSupport,
               'text-ink-500 hover:text-navy-900' => ! $isSupport,
           ])
           @if ($isSupport) aria-current="page" @endif>
            @if ($isSupport)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-lifebuoy class="size-5.5 transition group-hover:scale-105" />
            <span>Support</span>
        </a>
    </div>
</nav>
