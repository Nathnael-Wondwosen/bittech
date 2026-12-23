{{-- Dashboard → Today: the day at a glance on a dark band in the admin colours. --}}
@php
    $chips = [
        'sky' => 'bg-sky-400/15 text-sky-300 ring-sky-300/25',
        'emerald' => 'bg-emerald-400/15 text-emerald-300 ring-emerald-300/25',
        'red' => 'bg-red-500/20 text-red-300 ring-red-300/30',
        'amber' => 'bg-amber-400/15 text-amber-300 ring-amber-300/25',
        'white' => 'bg-white/10 text-white/80 ring-white/15',
    ];
    $kinds = [
        'late-return' => ['Late return', 'bg-red-500/20 text-red-200 ring-red-300/30', 'heroicon-m-exclamation-triangle'],
        'late-pickup' => ['Not picked up', 'bg-red-500/20 text-red-200 ring-red-300/30', 'heroicon-m-exclamation-triangle'],
        'pickup' => ['Out', 'bg-sky-400/15 text-sky-200 ring-sky-300/25', 'heroicon-m-arrow-up-right'],
        'return' => ['Back', 'bg-emerald-400/15 text-emerald-200 ring-emerald-300/25', 'heroicon-m-arrow-down-left'],
    ];
@endphp

<x-filament-widgets::widget>
    <div class="relative overflow-hidden rounded-2xl text-white shadow-lg ring-1 ring-black/5"
         style="background: radial-gradient(60% 120% at 100% 0%, {{ $navy[600] }}88, transparent 60%), radial-gradient(40% 80% at 0% 100%, {{ $brand }}26, transparent 70%), linear-gradient(135deg, {{ $navy[900] }}, {{ $navy[950] }})">
        {{-- Faint grid texture --}}
        <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
             style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 28px 28px; mask-image: linear-gradient(to bottom, black, transparent 85%)"></div>

        <div class="relative grid gap-6 p-5 sm:p-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] xl:gap-8">
            {{-- Left: summary + tiles --}}
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-bold tracking-[0.14em] uppercase ring-1 ring-white/15">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span>
                        </span>
                        Today
                    </span>
                    <span class="text-sm text-white/60">{{ now()->format('l, F j') }}</span>
                </div>
                <p class="mt-3 max-w-2xl text-lg leading-snug font-semibold text-white sm:text-xl">{{ $summary }}</p>

                <div class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-3 2xl:grid-cols-5">
                    @foreach ($tiles as $tile)
                        <a href="{{ $tile['url'] }}" wire:navigate.hover
                           class="group relative flex flex-col rounded-xl bg-white/[0.06] p-3.5 ring-1 ring-white/10 backdrop-blur-sm transition hover:-translate-y-0.5 hover:bg-white/[0.11] hover:ring-white/20">
                            <div class="flex items-center justify-between">
                                <span @class(['flex size-8 items-center justify-center rounded-lg ring-1', $chips[$tile['tone']]])>
                                    <x-filament::icon :icon="$tile['icon']" class="size-4" />
                                </span>
                                <x-filament::icon icon="heroicon-m-arrow-up-right" class="size-3.5 text-white/0 transition group-hover:text-white/60" />
                            </div>
                            <div class="mt-3 text-3xl leading-none font-bold tabular-nums">{{ $tile['value'] }}</div>
                            <div class="mt-1.5 text-xs font-semibold text-white/90">{{ $tile['label'] }}</div>
                            <div class="text-[11px] text-white/55">{{ $tile['hint'] }}</div>
                            @isset($tile['meter'])
                                <div class="mt-2 h-1 overflow-hidden rounded-full bg-white/10">
                                    <div class="h-full rounded-full bg-emerald-400 transition-all" style="width: {{ $tile['meter'] }}%"></div>
                                </div>
                            @endisset
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Right: today's schedule --}}
            <div class="flex min-w-0 flex-col rounded-xl bg-white/[0.05] ring-1 ring-white/10">
                <div class="flex items-center justify-between border-b border-white/10 px-4 py-3">
                    <h3 class="text-sm font-semibold">Today's schedule</h3>
                    <a href="{{ $calendarUrl }}" wire:navigate.hover class="inline-flex items-center gap-1 text-xs font-semibold text-white/70 transition hover:text-white">
                        Fleet calendar <x-filament::icon icon="heroicon-m-arrow-right" class="size-3.5" />
                    </a>
                </div>

                @if ($schedule->isEmpty())
                    <div class="flex flex-1 flex-col items-center justify-center gap-2 px-6 py-10 text-center">
                        <span class="flex size-11 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15">
                            <x-filament::icon icon="heroicon-o-sun" class="size-5 text-white/80" />
                        </span>
                        <p class="text-sm font-semibold">A quiet day</p>
                        <p class="text-xs text-white/55">No pickups, returns or late bookings today.</p>
                    </div>
                @else
                    <ul class="divide-y divide-white/[0.07]">
                        @foreach ($schedule as $item)
                            @php
                                [$label, $tone, $icon] = $kinds[$item['kind']];
                                $b = $item['booking'];
                            @endphp
                            <li class="group flex items-center gap-3 px-4 py-2.5 transition hover:bg-white/[0.04]">
                                <span @class(['inline-flex w-[6.5rem] shrink-0 items-center gap-1 rounded-md px-1.5 py-1 text-[10px] font-bold tracking-wide uppercase ring-1', $tone])>
                                    <x-filament::icon :icon="$icon" class="size-3" /> {{ $label }}
                                </span>
                                <a href="{{ $item['url'] }}" wire:navigate.hover class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold group-hover:underline">{{ $b->vehicle?->name ?? 'Vehicle removed' }}</span>
                                    <span class="block truncate text-xs text-white/55">{{ $b->customer_name }} · {{ $item['detail'] }}</span>
                                </a>
                                @if ($b->customer_phone)
                                    <a href="{{ tel_href($b->customer_phone) }}"
                                       x-tooltip="{ content: @js('Call '.$b->customer_phone), theme: $store.theme }"
                                       class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/[0.07] text-white/80 ring-1 ring-white/10 transition hover:bg-white hover:text-gray-950">
                                        <x-filament::icon icon="heroicon-m-phone" class="size-4" />
                                        <span class="sr-only">Call {{ $b->customer_name }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($more)
                        <a href="{{ $calendarUrl }}" wire:navigate.hover class="border-t border-white/10 px-4 py-2.5 text-center text-xs font-semibold text-white/70 transition hover:text-white">
                            + {{ $more }} more today
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
