@php
    $dates = $range ? ['from' => $range[0]->toDateString(), 'to' => $range[1]->toDateString()] : [];
    $filterCount = $this->activeFilterCount();
@endphp

<div x-data="{ filters: false }">
    {{-- Rent / Buy + categories --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex w-full rounded-2xl bg-ink-100 p-1 sm:w-auto" role="tablist">
            @foreach (['rent' => 'Rent a car', 'sale' => 'Buy a car'] as $value => $label)
                <button type="button" role="tab" wire:click="$set('listing', '{{ $value }}')" aria-selected="{{ $listing === $value ? 'true' : 'false' }}"
                        @class([
                            'flex-1 rounded-xl px-5 py-2.5 text-sm font-bold transition sm:flex-none',
                            'bg-white text-ink-950 shadow-sm' => $listing === $value,
                            'text-ink-500 hover:text-ink-800' => $listing !== $value,
                        ])>{{ $label }}</button>
            @endforeach
        </div>

        <div class="relative -mx-4 flex gap-2 overflow-x-auto px-4 py-1 no-scrollbar sm:-mx-1 sm:px-1">
            <button type="button" wire:click="$set('category', '')"
                    @class(['chip shrink-0 px-4 py-2 text-sm ring-1 transition', 'bg-navy-800 text-white ring-navy-800' => ! $category, 'bg-white text-ink-700 ring-ink-200 hover:ring-ink-300' => $category])>
                All types
            </button>
            @foreach ($this->categories as $cat)
                <button type="button" wire:click="$set('category', '{{ $cat->slug }}')"
                        @class(['chip shrink-0 px-4 py-2 text-sm ring-1 transition', 'bg-navy-800 text-white ring-navy-800' => $category === $cat->slug, 'bg-white text-ink-700 ring-ink-200 hover:ring-ink-300' => $category !== $cat->slug])>
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="mt-6 card p-4 sm:p-5">
        <button type="button" class="flex w-full items-center justify-between lg:hidden" @click="filters = !filters" :aria-expanded="filters.toString()">
            <span class="flex items-center gap-2 text-sm font-bold text-ink-900">
                <x-heroicon-o-adjustments-horizontal class="size-5" /> Filters
                @if ($filterCount)
                    <span class="chip bg-brand-600 text-white">{{ $filterCount }}</span>
                @endif
            </span>
            <x-heroicon-m-chevron-down class="size-5 text-ink-400 transition" ::class="filters && 'rotate-180'" />
        </button>

        <div class="hidden lg:block" :class="filters && '!block mt-4 lg:mt-0'">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-12 lg:items-end">
                @if ($listing === 'rent')
                    <div class="lg:col-span-2">
                        <label for="f-from" class="label text-xs">Pickup date</label>
                        <input id="f-from" type="date" wire:model.live="from" min="{{ today()->toDateString() }}" class="input px-3 py-2.5 text-sm">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="f-to" class="label text-xs">Return date</label>
                        <input id="f-to" type="date" wire:model.live="to" min="{{ $from ?: today()->toDateString() }}" class="input px-3 py-2.5 text-sm">
                    </div>
                @endif
                <div @class(['lg:col-span-2', 'lg:col-span-3' => $listing !== 'rent'])>
                    <label for="f-trans" class="label text-xs">Transmission</label>
                    <select id="f-trans" wire:model.live="transmission" class="input px-3 py-2.5 text-sm">
                        <option value="">Any</option>
                        @foreach (\App\Enums\Transmission::cases() as $t)
                            <option value="{{ $t->value }}">{{ $t->getLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <div @class(['lg:col-span-2', 'lg:col-span-3' => $listing !== 'rent'])>
                    <label for="f-seats" class="label text-xs">Seats</label>
                    <select id="f-seats" wire:model.live="seats" class="input px-3 py-2.5 text-sm">
                        <option value="">Any</option>
                        @foreach ([4, 5, 7, 12] as $n)
                            <option value="{{ $n }}">{{ $n }}+ seats</option>
                        @endforeach
                    </select>
                </div>
                @if ($listing === 'rent')
                    <div class="lg:col-span-2">
                        <label for="f-status" class="label text-xs">Status</label>
                        <select id="f-status" wire:model.live="status" class="input px-3 py-2.5 text-sm" @disabled($range)>
                            <option value="">Any</option>
                            <option value="available">Available now</option>
                            <option value="rented">Currently rented</option>
                        </select>
                    </div>
                @endif
                <div @class(['lg:col-span-2', 'col-span-2 lg:col-span-6' => $listing !== 'rent'])>
                    <label for="f-sort" class="label text-xs">Sort by</label>
                    <select id="f-sort" wire:model.live="sort" class="input px-3 py-2.5 text-sm">
                        @foreach (\App\Livewire\VehicleBrowser::SORTS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Result summary --}}
    <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-600" aria-live="polite">
            <span class="font-bold text-ink-950">{{ $vehicles->total() }}</span>
            {{ str('vehicle')->plural($vehicles->total()) }}
            @if ($range)
                available
                <span class="chip ml-1 bg-brand-50 text-brand-800">
                    {{ $range[0]->format('M j') }} → {{ $range[1]->format('M j') }}
                    <button type="button" wire:click="clearDates" class="-mr-1 rounded-full p-0.5 hover:bg-brand-100" aria-label="Clear dates">
                        <x-heroicon-m-x-mark class="size-3.5" />
                    </button>
                </span>
            @endif
        </p>
        @if ($filterCount)
            <button type="button" wire:click="clearFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Clear all filters</button>
        @endif
    </div>

    {{-- Grid --}}
    <div class="relative mt-5">
        <div wire:loading.delay.class="opacity-40 pointer-events-none" class="transition-opacity duration-200">
            @if ($vehicles->isEmpty())
                <div class="card flex flex-col items-center px-6 py-16 text-center">
                    <div class="flex size-16 items-center justify-center rounded-2xl bg-ink-50">
                        <x-heroicon-o-magnifying-glass class="size-8 text-ink-400" />
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-ink-950">No vehicles match your search</h3>
                    <p class="mt-2 max-w-md text-sm text-ink-500">
                        Try different dates or remove a filter. You can also call us — we often find a solution.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <button type="button" wire:click="clearFilters" class="btn btn-primary">Show all vehicles</button>
                        <a href="{{ tel_href(setting('phone')) }}" class="btn btn-light"><x-heroicon-o-phone class="size-4" /> Call us</a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($vehicles as $vehicle)
                        <x-vehicle-card :vehicle="$vehicle" :available="$range ? true : null" :dates="$dates" wire:key="v-{{ $vehicle->id }}" />
                    @endforeach
                </div>

                @if ($vehicles->hasPages())
                    <div class="mt-10">{{ $vehicles->links(data: ['scrollTo' => '#fleet']) }}</div>
                @endif
            @endif
        </div>

        <div wire:loading.delay class="pointer-events-none absolute inset-x-0 top-24 flex justify-center">
            <span class="chip bg-white px-4 py-2 text-sm text-ink-700 shadow-lift ring-1 ring-ink-100">
                <svg class="size-4 animate-spin text-brand-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                Updating…
            </span>
        </div>
    </div>
</div>
