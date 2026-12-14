{{-- Appearance → Theme: one-click presets, each drawn as a small swatch of its own look. --}}
@php
    use App\Support\Theme\Theme;
    use App\Support\Theme\ThemeOptions;

    $current = $getState();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div>
        <div class="mb-3 flex items-end justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Start from a preset</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Colours, fonts and shape in one click. Fine-tune anything below.</p>
            </div>
            @if ($current === 'custom')
                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-[11px] font-semibold text-primary-700 ring-1 ring-primary-600/20 dark:bg-primary-500/10 dark:text-primary-300">
                    <x-filament::icon icon="heroicon-m-adjustments-horizontal" class="size-3.5" /> Custom
                </span>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-2 2xl:grid-cols-4">
            @foreach ($presets as $id => [$label, $description])
                @php
                    $t = Theme::sanitize(ThemeOptions::presetLook($id));
                    $navy = Theme::palette('navy', $t['navy']);
                    $selected = $current === $id;
                @endphp
                <button type="button"
                        wire:click="applyPreset('{{ $id }}')"
                        wire:loading.attr="disabled" wire:target="applyPreset"
                        aria-pressed="{{ $selected ? 'true' : 'false' }}"
                        @class([
                            'group relative rounded-xl p-1.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                            'bg-primary-50/60 ring-2 ring-primary-500 dark:bg-primary-500/10' => $selected,
                            'bg-white ring-1 ring-gray-950/10 hover:-translate-y-0.5 hover:shadow-md hover:ring-gray-950/20 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-white/20' => ! $selected,
                        ])>
                    {{-- Mini look: dark band, heading in its font, brand button, highlight rule. --}}
                    <div class="relative h-[4.5rem] overflow-hidden rounded-lg p-2.5"
                         style="background: linear-gradient(160deg, {{ $navy[800] }}, {{ $navy[950] }}); border-radius: {{ ThemeOptions::CORNER_STYLE[$t['cornerStyle']][1] * 0.5 }}rem">
                        <div class="absolute -top-6 -right-6 size-16 rounded-full opacity-40 blur-xl" style="background: {{ $t['brand'] }}"></div>
                        <div class="relative text-lg leading-none text-white"
                             style="font-family: {{ ThemeOptions::fontStack($t['headingFont']) }}; font-weight: {{ $t['headingWeight'] }}">Aa</div>
                        <div class="relative mt-1.5 h-0.5 w-6 rounded-full" style="background: {{ $t['gold'] }}"></div>
                        <div class="absolute bottom-2 left-2.5 h-3.5 w-10"
                             style="background: {{ $t['brand'] }}; border-radius: {{ ThemeOptions::BUTTON_SHAPE[$t['buttonShape']][1] }}"></div>
                        <div class="absolute right-2.5 bottom-2 flex gap-0.5">
                            @foreach ([$t['brand'], $navy[500], $t['gold']] as $dot)
                                <span class="size-2 rounded-full ring-1 ring-white/30" style="background: {{ $dot }}"></span>
                            @endforeach
                        </div>
                    </div>

                    <div class="px-1 pt-2 pb-0.5">
                        <div class="truncate text-[13px] font-semibold text-gray-950 dark:text-white">{{ $label }}</div>
                        <div class="truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $description }}</div>
                    </div>

                    @if ($selected)
                        <span class="absolute top-2.5 right-2.5 flex size-5 items-center justify-center rounded-full bg-white text-primary-600 shadow">
                            <x-filament::icon icon="heroicon-m-check" class="size-3.5" />
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>
</x-dynamic-component>
