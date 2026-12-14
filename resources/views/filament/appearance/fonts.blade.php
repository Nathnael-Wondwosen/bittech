{{-- Appearance → Typography: font picker. Each card is set in its own font (loaded by the page). --}}
@php
    use App\Support\Theme\ThemeOptions;

    $state = $getState();
    $name = $field->getName();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-2 2xl:grid-cols-3" role="radiogroup">
        @foreach ($fonts as $id)
            @php
                [$label, , $description, $serif] = ThemeOptions::FONTS[$id];
                $selected = $state === $id;
            @endphp
            <button type="button"
                    role="radio" aria-checked="{{ $selected ? 'true' : 'false' }}"
                    wire:click="setField('{{ $name }}', '{{ $id }}')"
                    @class([
                        'group relative flex items-center gap-3 rounded-xl p-2.5 pr-3 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                        'bg-primary-50/60 ring-2 ring-primary-500 dark:bg-primary-500/10' => $selected,
                        'bg-white ring-1 ring-gray-950/10 hover:ring-gray-950/25 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-white/25' => ! $selected,
                    ])>
                <span @class([
                          'flex size-11 shrink-0 items-center justify-center rounded-lg text-2xl leading-none',
                          'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' => $selected,
                          'bg-gray-50 text-gray-950 dark:bg-white/5 dark:text-white' => ! $selected,
                      ])
                      style="font-family: {{ ThemeOptions::fontStack($id) }}; font-weight: {{ $weight }}">{{ $sample }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-semibold text-gray-950 dark:text-white">{{ $label }}</span>
                    <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $description }}{{ $serif ? ' · serif' : '' }}</span>
                </span>
                @if ($selected)
                    <x-filament::icon icon="heroicon-s-check-circle" class="absolute top-1.5 right-1.5 size-4 text-primary-500" />
                @endif
            </button>
        @endforeach
    </div>
</x-dynamic-component>
