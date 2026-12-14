{{-- Appearance → Homepage hero: layout picker, each drawn as a wireframe in the current colours. --}}
@php
    use App\Support\Theme\Theme;
    use App\Support\Theme\ThemeOptions;

    $current = $getState();
    $navy = Theme::palette('navy', $theme['navy']);
    $brand = $theme['brand'];
    $gold = $theme['gold'];
    $btn = ThemeOptions::BUTTON_SHAPE[$theme['buttonShape']][1];
    $photo = "linear-gradient(135deg, {$navy[700]} 0%, {$navy[500]} 45%, #8a9bb8 70%, #c9b89a 100%)";
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div>
        <div class="mb-3">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Layout</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">The first thing visitors see on the homepage.</p>
        </div>

        <div class="grid grid-cols-2 gap-3" role="radiogroup">
            @foreach ($styles as $id => [$label, $description])
                @php $selected = $current === $id; @endphp
                <button type="button"
                        role="radio" aria-checked="{{ $selected ? 'true' : 'false' }}"
                        wire:click="setField('heroStyle', '{{ $id }}')"
                        @class([
                            'group relative rounded-xl p-1.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                            'bg-primary-50/60 ring-2 ring-primary-500 dark:bg-primary-500/10' => $selected,
                            'bg-white ring-1 ring-gray-950/10 hover:-translate-y-0.5 hover:shadow-md dark:bg-white/5 dark:ring-white/10' => ! $selected,
                        ])>
                    <div class="relative aspect-[16/9] overflow-hidden rounded-lg">
                        @switch($id)
                            @case('classic')
                                <div class="absolute inset-0" style="background: radial-gradient(60% 80% at 80% 50%, {{ $navy[600] }}, transparent 70%), linear-gradient({{ $navy[900] }}, {{ $navy[950] }})"></div>
                                <div class="absolute top-[22%] left-[8%] w-[42%] space-y-1">
                                    <div class="h-1 w-1/3 rounded-full" style="background: {{ $brand }}"></div>
                                    <div class="h-2 w-full rounded-sm bg-white"></div>
                                    <div class="h-2 w-3/4 rounded-sm bg-white"></div>
                                    <div class="h-1.5 w-1/2 rounded-sm" style="background: {{ $gold }}"></div>
                                    <div class="!mt-2 h-2.5 w-1/3" style="background: {{ $brand }}; border-radius: {{ $btn }}"></div>
                                </div>
                                <div class="absolute top-[30%] right-[7%] h-[34%] w-[38%] rounded-[40%_50%_20%_20%] bg-white/80"></div>
                                <svg class="absolute -bottom-px left-0 w-full text-white dark:text-gray-900" viewBox="0 0 100 12" preserveAspectRatio="none"><path d="M0 12V7C30 0 70 0 100 7v5z" fill="currentColor"/></svg>
                                @break

                            @case('slideshow')
                                <div class="absolute inset-0" style="background: {{ $photo }}"></div>
                                <div class="absolute inset-0" style="background: linear-gradient(90deg, {{ $navy[950] }}ee, {{ $navy[950] }}55 70%, transparent)"></div>
                                <div class="absolute top-[24%] left-[8%] w-[46%] space-y-1">
                                    <div class="h-1 w-1/4 rounded-full bg-white/60"></div>
                                    <div class="h-2 w-full rounded-sm bg-white"></div>
                                    <div class="h-2 w-2/3 rounded-sm" style="background: {{ $gold }}"></div>
                                    <div class="!mt-2 h-2.5 w-1/3" style="background: {{ $brand }}; border-radius: {{ $btn }}"></div>
                                </div>
                                {{-- See-through header floating over the photo --}}
                                <div class="absolute inset-x-[8%] top-[8%] flex items-center justify-between">
                                    <div class="h-2 w-5 rounded-[2px]" style="background: {{ $brand }}"></div>
                                    <div class="flex gap-1">
                                        @foreach (range(1, 4) as $_)<div class="h-0.5 w-2.5 rounded-full bg-white/70"></div>@endforeach
                                    </div>
                                </div>
                                <div class="absolute right-[8%] bottom-[10%] left-[8%] flex gap-1.5">
                                    <div class="h-0.5 flex-1 rounded-full bg-white"></div>
                                    <div class="h-0.5 flex-1 rounded-full bg-white/30"></div>
                                    <div class="h-0.5 flex-1 rounded-full bg-white/30"></div>
                                </div>
                                @break

                            @case('split')
                                <div class="absolute inset-0" style="background: {{ $navy[50] }}"></div>
                                <div class="absolute top-[26%] left-[8%] w-[40%] space-y-1">
                                    <div class="h-1 w-1/3 rounded-full" style="background: {{ $brand }}"></div>
                                    <div class="h-2 w-full rounded-sm" style="background: {{ $navy[900] }}"></div>
                                    <div class="h-2 w-2/3 rounded-sm" style="background: {{ $navy[900] }}"></div>
                                    <div class="h-1 w-3/4 rounded-sm" style="background: {{ $navy[300] }}"></div>
                                    <div class="!mt-2 h-2.5 w-1/3" style="background: {{ $brand }}; border-radius: {{ $btn }}"></div>
                                </div>
                                <div class="absolute top-[14%] right-[7%] bottom-[14%] w-[38%] rounded-lg p-1 shadow-lg" style="background: white">
                                    <div class="size-full rounded-md" style="background: {{ $photo }}"></div>
                                </div>
                                @break

                            @case('centered')
                                <div class="absolute inset-0" style="background: {{ $photo }}"></div>
                                <div class="absolute inset-0" style="background: {{ $navy[950] }}cc"></div>
                                <div class="absolute inset-x-[22%] top-[22%] flex flex-col items-center space-y-1">
                                    <div class="h-2 w-full rounded-sm bg-white"></div>
                                    <div class="h-2 w-2/3 rounded-sm" style="background: {{ $gold }}"></div>
                                </div>
                                <div class="absolute inset-x-[14%] top-[56%] flex h-[17%] items-center gap-1 rounded-md bg-white p-1">
                                    <div class="h-full flex-1 rounded-sm bg-gray-100"></div>
                                    <div class="h-full flex-1 rounded-sm bg-gray-100"></div>
                                    <div class="h-full w-1/4" style="background: {{ $brand }}; border-radius: {{ $btn }}"></div>
                                </div>
                                <svg class="absolute -bottom-px left-0 w-full text-white dark:text-gray-900" viewBox="0 0 100 8" preserveAspectRatio="none"><path d="M0 8V5C30 0 70 0 100 5v3z" fill="currentColor"/></svg>
                                @break
                        @endswitch
                    </div>

                    <div class="px-1 pt-2 pb-0.5">
                        <div class="flex items-center gap-1.5 text-[13px] font-semibold text-gray-950 dark:text-white">
                            {{ $label }}
                            @if ($id === 'classic')
                                <span class="rounded bg-gray-100 px-1 py-px text-[9px] font-bold tracking-wide text-gray-500 uppercase dark:bg-white/10">Original</span>
                            @endif
                        </div>
                        <div class="line-clamp-2 text-[11px] leading-snug text-gray-500 dark:text-gray-400">{{ $description }}</div>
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
