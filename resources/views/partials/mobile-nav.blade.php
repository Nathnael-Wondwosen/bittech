@php
    $isHome = request()->routeIs('home');
    $isSale = request()->routeIs('vehicles.index') && request('listing') === 'sale';
    $isFleet = (request()->routeIs('vehicles.*') && ! $isSale) || request()->routeIs('rates', 'how-to-rent', 'chauffeur', 'corporate');
    $isBooking = request()->routeIs('booking.lookup', 'booking.confirmed');
    $isContact = request()->routeIs('contact');
@endphp

<nav class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-ink-100/90 bg-white/95 shadow-[0_-10px_30px_-15px_rgb(15_27_56/0.18)] backdrop-blur-xl lg:hidden pb-[env(safe-area-inset-bottom)]"
     aria-label="Mobile navigation">
    <div class="mx-auto grid h-16 max-w-lg grid-cols-5 items-center px-1">
        <a href="{{ route('home') }}" wire:navigate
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

        <a href="{{ route('vehicles.index') }}" wire:navigate
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isFleet,
               'text-ink-500 hover:text-navy-900' => ! $isFleet,
           ])
           @if ($isFleet) aria-current="page" @endif>
            @if ($isFleet)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-squares-2x2 class="size-5.5 transition group-hover:scale-105" />
            <span>Fleet</span>
        </a>

        <a href="{{ route('vehicles.index', ['listing' => 'rent']) }}" wire:navigate
           class="group relative -mt-4 flex flex-col items-center justify-center transition active:scale-95"
           aria-label="Book a car">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-600 text-on-brand shadow-glow ring-4 ring-white transition group-hover:bg-brand-700">
                <x-heroicon-o-key class="size-5.5" />
            </span>
            <span class="mt-0.5 text-[10.5px] font-bold text-navy-900">Book</span>
        </a>

        <a href="{{ route('booking.lookup') }}" wire:navigate
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isBooking,
               'text-ink-500 hover:text-navy-900' => ! $isBooking,
           ])
           @if ($isBooking) aria-current="page" @endif>
            @if ($isBooking)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-clipboard-document-check class="size-5.5 transition group-hover:scale-105" />
            <span>My Trip</span>
        </a>

        <a href="{{ route('contact') }}" wire:navigate
           @class([
               'group relative flex flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] font-semibold transition active:scale-95',
               'text-brand-600 font-bold' => $isContact,
               'text-ink-500 hover:text-navy-900' => ! $isContact,
           ])
           @if ($isContact) aria-current="page" @endif>
            @if ($isContact)
                <span class="absolute top-0 h-0.5 w-6 rounded-full bg-brand-600"></span>
            @endif
            <x-heroicon-o-chat-bubble-left-right class="size-5.5 transition group-hover:scale-105" />
            <span>Contact</span>
        </a>
    </div>
</nav>
