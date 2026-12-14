{{-- Website → Appearance: editor on the left, live preview of the real website on the right. --}}
@php
    use App\Support\Theme\ThemeOptions;

    // Every selectable font, so the font cards and specimens render in their own typeface.
    $fontEntries = collect(ThemeOptions::FONTS)->keys()
        ->diff(ThemeOptions::BUILT_IN_FONTS)
        ->map(fn ($id) => "resources/css/fonts/{$id}.css")
        ->values()->all();

    $pages = [
        route('home', absolute: false) => 'Home',
        route('vehicles.index', absolute: false) => 'Vehicles',
        route('services', absolute: false) => 'Services',
        route('rates', absolute: false) => 'Rates',
        route('about', absolute: false) => 'About',
        route('chauffeur', absolute: false) => 'Chauffeur & airport',
        route('corporate', absolute: false) => 'Corporate',
        route('contact', absolute: false) => 'Contact',
    ];

    $dirty = $this->isDirty();
    $warnings = $this->warnings();
@endphp

<x-filament-panels::page>
    {{-- Inside the page: a Livewire component must have a single root element. --}}
    @vite($fontEntries)

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(420px,520px)_minmax(0,1fr)]">

        {{-- ============================================================ Editor --}}
        <div class="min-w-0 space-y-6">
            {{-- Status & publishing --}}
            <div class="sticky top-[4.75rem] z-20 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl bg-white/90 py-2.5 pr-2.5 pl-4 shadow-sm ring-1 ring-gray-950/5 backdrop-blur-md dark:bg-gray-900/90 dark:ring-white/10">
                <div class="flex min-w-0 items-center gap-2.5">
                    @if ($dirty)
                        <span class="relative flex size-2.5">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-60"></span>
                            <span class="relative inline-flex size-2.5 rounded-full bg-amber-500"></span>
                        </span>
                        <span class="text-sm font-semibold text-gray-950 dark:text-white">Unpublished changes</span>
                    @else
                        <span class="inline-flex size-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-sm font-semibold text-gray-950 dark:text-white">Live on the website</span>
                    @endif

                    @if ($warnings)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300"
                              x-tooltip="{ content: @js(implode(' ', $warnings)), theme: $store.theme }">
                            <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-3.5" />
                            {{ count($warnings) }} {{ str('readability warning')->plural(count($warnings)) }}
                        </span>
                    @endif
                </div>

                <div class="ml-auto flex items-center gap-1">
                    {{ $this->historyAction }}
                    {{ $this->importAction }}
                    {{ $this->exportAction }}
                    {{ $this->resetAction }}
                    <span class="mx-1 h-6 w-px bg-gray-200 dark:bg-white/10"></span>
                    {{ $this->discardAction }}
                    {{ $this->publishAction }}
                </div>
            </div>

            {{ $this->form }}
        </div>

        {{-- ============================================================ Live preview --}}
        <div wire:ignore class="min-w-0 xl:sticky xl:top-[4.75rem]"
             x-data="{
                 device: 'desktop',
                 widths: { desktop: 1440, tablet: 834, mobile: 390 },
                 path: '/',
                 loading: true,
                 scale: 1,
                 stageHeight: 720,
                 init() {
                     new ResizeObserver(() => this.fit()).observe(this.$refs.stage)
                     this.$watch('device', () => this.$nextTick(() => this.fit()))
                     this.fit()
                 },
                 fit() {
                     const stage = this.$refs.stage
                     const gutter = this.device === 'desktop' ? 0 : 48
                     this.stageHeight = stage.clientHeight - (this.device === 'desktop' ? 0 : 48)
                     this.scale = Math.min(1, (stage.clientWidth - gutter) / this.widths[this.device])
                 },
                 url(path) {
                     const url = new URL(path, window.location.origin)
                     url.searchParams.set('theme-preview', '1')
                     return url.toString()
                 },
                 go(path) {
                     if (! path) return
                     this.loading = true
                     this.$refs.frame.src = this.url(path)
                 },
                 reload() {
                     this.loading = true
                     try { this.$refs.frame.contentWindow.location.reload() } catch (e) { this.go(this.path) }
                 },
                 push(detail) {
                     if (detail.reload) return this.reload()
                     this.$refs.frame.contentWindow?.postMessage({ type: 'bittech:theme', css: detail.css, fonts: detail.fonts }, window.location.origin)
                 },
                 ready(event) {
                     if (event.origin !== window.location.origin || event.data?.type !== 'bittech:preview-ready') return
                     this.loading = false
                     this.path = event.data.path
                 },
             }"
             x-on:theme-preview.window="push($event.detail)"
             x-on:message.window="ready($event)">
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                {{-- Browser chrome --}}
                <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 px-4 py-2.5 dark:border-white/10">
                    <div class="hidden gap-1.5 sm:flex" aria-hidden="true">
                        <span class="size-3 rounded-full bg-[#ff5f57]"></span>
                        <span class="size-3 rounded-full bg-[#febc2e]"></span>
                        <span class="size-3 rounded-full bg-[#28c840]"></span>
                    </div>

                    <div class="flex min-w-0 flex-1 items-center gap-2 rounded-lg bg-gray-100 px-3 py-1.5 text-xs text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <x-filament::icon icon="heroicon-m-lock-closed" class="size-3.5 shrink-0" />
                        <span class="truncate">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost() }}<span class="text-gray-950 dark:text-white" x-text="path === '/' ? '' : path"></span></span>
                        <span class="ml-auto inline-flex shrink-0 items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-bold tracking-wide text-primary-700 uppercase dark:bg-primary-500/10 dark:text-primary-300">
                            <span class="size-1.5 rounded-full bg-primary-500" :class="loading ? 'animate-pulse' : ''"></span>
                            <span x-text="loading ? 'Loading' : 'Preview'">Preview</span>
                        </span>
                    </div>

                    <select x-on:change="go($event.target.value); $event.target.value = ''"
                            aria-label="Preview another page"
                            class="rounded-lg border-0 bg-gray-100 py-1.5 pr-8 pl-3 text-xs font-medium text-gray-700 ring-0 focus:ring-2 focus:ring-primary-500 dark:bg-white/5 dark:text-gray-200">
                        <option value="">Go to page…</option>
                        @foreach ($pages as $url => $label)
                            <option value="{{ $url }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-white/5" role="group" aria-label="Device">
                        @foreach (['desktop' => 'heroicon-m-computer-desktop', 'tablet' => 'heroicon-m-device-tablet', 'mobile' => 'heroicon-m-device-phone-mobile'] as $id => $icon)
                            <button type="button" x-on:click="device = '{{ $id }}'"
                                    :class="device === '{{ $id }}' ? 'bg-white text-gray-950 shadow-sm dark:bg-white/15 dark:text-white' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                                    :aria-pressed="device === '{{ $id }}'"
                                    x-tooltip="{ content: @js(ucfirst($id)), theme: $store.theme }"
                                    class="rounded-md p-1.5 transition">
                                <x-filament::icon :icon="$icon" class="size-4" />
                            </button>
                        @endforeach
                    </div>

                    <button type="button" x-on:click="reload()" x-tooltip="{ content: 'Reload preview', theme: $store.theme }"
                            class="rounded-lg p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <x-filament::icon icon="heroicon-m-arrow-path" class="size-4" ::class="loading ? 'animate-spin' : ''" />
                    </button>
                </div>

                {{-- Stage: the site is rendered at a real device width and scaled to fit. --}}
                <div x-ref="stage"
                     class="relative flex h-[calc(100dvh-13rem)] min-h-[560px] justify-center overflow-hidden"
                     :class="device === 'desktop' ? 'bg-white' : 'items-start bg-gray-100 pt-6 dark:bg-gray-950'">
                    <div class="relative overflow-hidden bg-white transition-[width] duration-300"
                         :class="device === 'desktop' ? '' : 'rounded-[1.75rem] shadow-xl ring-8 ring-gray-900 dark:ring-gray-800'"
                         :style="`width: ${widths[device] * scale}px; height: ${stageHeight}px`">
                        <iframe x-ref="frame"
                                src="{{ route('home', ['theme-preview' => 1]) }}"
                                title="Website preview"
                                x-on:load="loading = false"
                                class="absolute top-0 left-0 origin-top-left border-0 bg-white"
                                :style="`width: ${widths[device]}px; height: ${stageHeight / scale}px; transform: scale(${scale})`"></iframe>
                    </div>

                    <div x-show="loading" x-transition.opacity
                         class="pointer-events-none absolute inset-x-0 top-0 h-0.5 overflow-hidden bg-primary-100 dark:bg-primary-500/20">
                        <div class="h-full w-1/3 animate-[appearance-progress_1.1s_ease-in-out_infinite] bg-primary-500"></div>
                    </div>
                </div>
            </div>

            <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">
                Only you see this preview. Visitors see the new look after you publish.
            </p>
        </div>
    </div>

    <style>
        @keyframes appearance-progress {
            from { transform: translateX(-100%); }
            to { transform: translateX(300%); }
        }
    </style>
</x-filament-panels::page>
