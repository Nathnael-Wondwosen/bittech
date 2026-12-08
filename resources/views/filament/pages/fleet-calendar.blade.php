@php
    $statusStyles = [
        'pending' => 'bg-amber-100 text-amber-900 ring-amber-300 dark:bg-amber-500/20 dark:text-amber-200',
        'confirmed' => 'bg-blue-100 text-blue-900 ring-blue-300 dark:bg-blue-500/20 dark:text-blue-200',
        'active' => 'bg-navy-800 text-white ring-navy-900',
        'completed' => 'bg-emerald-100 text-emerald-900 ring-emerald-300 dark:bg-emerald-500/20 dark:text-emerald-200',
    ];
    $grid = 'grid-template-columns: minmax(190px, 220px) repeat('.$days.', minmax('.($days > 14 ? 34 : 52).'px, 1fr));';
    $today = today();
@endphp

<x-filament-panels::page>
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <x-filament::button color="gray" icon="heroicon-m-chevron-left" wire:click="previous" size="sm" label-sr-only>Previous</x-filament::button>
            <x-filament::button color="gray" wire:click="today" size="sm">Today</x-filament::button>
            <x-filament::button color="gray" icon="heroicon-m-chevron-right" wire:click="next" size="sm" label-sr-only>Next</x-filament::button>
            <span class="ml-2 text-base font-semibold text-gray-950 dark:text-white">{{ $rangeLabel }}</span>
            <span class="ml-2 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $occupancy }}% booked</span>
        </div>

        <div class="flex items-center gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
            @foreach ([7 => '1 week', 14 => '2 weeks', 30 => '30 days'] as $n => $label)
                <button type="button" wire:click="setDays({{ $n }})"
                        @class(['rounded-md px-3 py-1 text-xs font-semibold transition',
                                'bg-white text-gray-950 shadow-sm dark:bg-white/10 dark:text-white' => $days === $n,
                                'text-gray-500 hover:text-gray-900 dark:text-gray-400' => $days !== $n])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- Timeline --}}
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:loading.class="opacity-60">
        <div class="min-w-max">
            {{-- Day header --}}
            <div class="grid border-b border-gray-200 dark:border-white/10" style="{{ $grid }}">
                <div class="sticky left-0 z-20 bg-white px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase dark:bg-gray-900">Vehicle</div>
                @foreach ($dates as $date)
                    <div @class([
                        'border-l border-gray-100 py-2 text-center dark:border-white/5',
                        'bg-brand-50 dark:bg-brand-600/10' => $date->isSameDay($today),
                        'bg-gray-50 dark:bg-white/[0.02]' => $date->isWeekend() && ! $date->isSameDay($today),
                    ])>
                        <div @class(['text-[10px] font-semibold uppercase', 'text-brand-600' => $date->isSameDay($today), 'text-gray-400' => ! $date->isSameDay($today)])>{{ $date->format('D') }}</div>
                        <div @class(['text-sm font-bold', 'text-brand-600' => $date->isSameDay($today), 'text-gray-900 dark:text-white' => ! $date->isSameDay($today)])>{{ $date->format('j') }}</div>
                    </div>
                @endforeach
            </div>

            {{-- Vehicle rows --}}
            @forelse ($rows as $row)
                @php $vehicle = $row['vehicle']; @endphp
                <div class="group grid border-b border-gray-100 last:border-b-0 dark:border-white/5" style="{{ $grid }}">
                    <a href="{{ \App\Filament\Resources\Vehicles\VehicleResource::getUrl('edit', ['record' => $vehicle]) }}"
                       class="sticky left-0 z-20 flex items-center gap-2.5 bg-white px-4 py-3 transition group-hover:bg-gray-50 dark:bg-gray-900 dark:group-hover:bg-white/5"
                       style="grid-row: 1; grid-column: 1;">
                        <span @class(['size-2 shrink-0 rounded-full',
                                      'bg-emerald-500' => $vehicle->status->value === 'available',
                                      'bg-navy-800' => $vehicle->status->value === 'rented',
                                      'bg-amber-500' => $vehicle->status->value === 'maintenance'])
                              title="{{ $vehicle->status->getLabel() }}"></span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $vehicle->name }}</span>
                            <span class="block truncate text-xs text-gray-500">{{ $vehicle->plate_number ?: $vehicle->category?->name }}</span>
                        </span>
                    </a>

                    @foreach ($dates as $i => $date)
                        <div @class([
                            'min-h-14 border-l border-gray-100 dark:border-white/5',
                            'bg-brand-50/60 dark:bg-brand-600/5' => $date->isSameDay($today),
                            'bg-gray-50/70 dark:bg-white/[0.02]' => $date->isWeekend() && ! $date->isSameDay($today),
                            'bg-[repeating-linear-gradient(45deg,transparent,transparent_6px,rgb(245_158_11/0.12)_6px,rgb(245_158_11/0.12)_12px)]' => $vehicle->status->value === 'maintenance',
                        ]) style="grid-row: 1; grid-column: {{ $i + 2 }};"></div>
                    @endforeach

                    @foreach ($row['bars'] as $bar)
                        @php $b = $bar['booking']; @endphp
                        <a href="{{ $bar['url'] }}"
                           title="{{ $b->reference }} · {{ $b->customer_name }} · {{ $b->pickup_date->format('M j') }} – {{ $b->return_date->format('M j') }} · {{ $b->status->getLabel() }}"
                           @class([
                               'relative z-10 mx-0.5 my-2 flex items-center gap-1.5 overflow-hidden px-2.5 text-xs font-semibold ring-1 transition hover:brightness-95 hover:shadow-md',
                               $statusStyles[$b->status->value] ?? 'bg-gray-100 text-gray-800 ring-gray-300',
                               'rounded-l-lg' => ! $bar['clippedStart'],
                               'rounded-r-lg' => ! $bar['clippedEnd'],
                           ])
                           style="grid-row: 1; grid-column: {{ $bar['col'] }} / span {{ $bar['span'] }};">
                            @if ($b->with_driver)<x-filament::icon icon="heroicon-m-user" class="size-3.5 shrink-0 opacity-70" />@endif
                            <span class="truncate">{{ $b->customer_name }}</span>
                            <span class="hidden shrink-0 opacity-60 sm:inline">{{ $b->reference }}</span>
                        </a>
                    @endforeach
                </div>
            @empty
                <div class="px-6 py-12 text-center text-sm text-gray-500">No rental vehicles yet. Add one under Fleet → Vehicles.</div>
            @endforelse
        </div>
    </div>

    {{-- Legend --}}
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-600 dark:text-gray-400">
        @foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'active' => 'On rent', 'completed' => 'Completed'] as $key => $label)
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded ring-1 {{ $statusStyles[$key] }}"></span>{{ $label }}</span>
        @endforeach
        <span class="inline-flex items-center gap-1.5"><x-filament::icon icon="heroicon-m-user" class="size-3.5" /> With driver</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-500"></span> Vehicle in maintenance</span>
        <span class="ml-auto">Click a booking to open it, or a vehicle name to edit it.</span>
    </div>
</x-filament-panels::page>
