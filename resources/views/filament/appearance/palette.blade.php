{{-- Appearance → Theme: the generated shade scales and live readability (contrast) checks. --}}
@php
    use App\Support\Theme\Theme;

    $scales = [
        ['Brand', $brand, 600],
        ['Dark', $navy, 900],
        ['Grey', $ink, 600],
    ];
@endphp

<div class="space-y-5">
    {{-- Shade scales; click a shade to copy its hex code. --}}
    <div class="space-y-3">
        @foreach ($scales as [$name, $shades, $key])
            <div>
                <div class="mb-1.5 flex items-center justify-between text-xs">
                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $name }}</span>
                    <span class="font-mono text-gray-400">{{ $shades[$key] }}</span>
                </div>
                <div class="flex h-9 overflow-hidden rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                    @foreach ($shades as $step => $hex)
                        <button type="button"
                                class="group relative flex-1 transition-[flex] duration-200 hover:flex-[1.8] focus-visible:flex-[1.8] focus-visible:outline-none"
                                style="background: {{ $hex }}"
                                aria-label="Copy {{ $name }} {{ $step }} ({{ $hex }})"
                                x-on:click="navigator.clipboard?.writeText('{{ $hex }}'); $tooltip('Copied {{ $hex }}', { theme: $store.theme, timeout: 1400 })">
                            @if ($step === $key)
                                <span class="absolute inset-x-0 bottom-1 mx-auto size-1.5 rounded-full"
                                      style="background: {{ Theme::contrast('#FFFFFF', $hex) >= 3 ? '#FFFFFF' : '#0A1022' }}"></span>
                            @endif
                            <span class="pointer-events-none absolute inset-0 flex items-center justify-center font-mono text-[9px] font-semibold opacity-0 transition group-hover:opacity-100"
                                  style="color: {{ Theme::contrast('#FFFFFF', $hex) >= 3 ? '#FFFFFF' : '#0A1022' }}">{{ $step }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Readability --}}
    <div>
        <div class="mb-2 flex items-center justify-between">
            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Readability</span>
            <span class="text-[11px] text-gray-400">WCAG contrast · AA needs 4.5:1</span>
        </div>
        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
            @foreach ($checks as [$label, $fg, $bg])
                @php
                    $ratio = Theme::contrast($fg, $bg);
                    [$grade, $tone] = match (true) {
                        $ratio >= 7 => ['AAA', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300'],
                        $ratio >= 4.5 => ['AA', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300'],
                        $ratio >= 3 => ['Large only', 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300'],
                        default => ['Fails', 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300'],
                    };
                @endphp
                <div class="flex items-center gap-3 rounded-lg bg-gray-50 p-2 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-md text-base font-bold ring-1 ring-gray-950/5"
                          style="background: {{ $bg }}; color: {{ $fg }}">Aa</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-xs font-medium text-gray-950 dark:text-white">{{ $label }}</div>
                        <div class="font-mono text-[11px] text-gray-500 dark:text-gray-400">{{ number_format($ratio, 1) }}:1</div>
                    </div>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $tone }}">{{ $grade }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @if ($warnings)
        <div class="rounded-lg bg-amber-50 p-3 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:ring-amber-400/20">
            <div class="flex gap-2.5">
                <x-filament::icon icon="heroicon-m-exclamation-triangle" class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <ul class="space-y-1 text-xs text-amber-800 dark:text-amber-200">
                    @foreach ($warnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
