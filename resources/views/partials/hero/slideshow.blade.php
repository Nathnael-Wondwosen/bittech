{{--
    Hero: "Cinematic slideshow" — full-screen photos with a slow zoom, numbered steps and a progress bar.
    Slides are edited in Website → Appearance → Hero (defaults to the main hero text + journey photos).
--}}
@php
    $slides = \App\Support\Theme\Theme::slides($theme);
    $ms = $theme['heroInterval'] * 1000;
@endphp

<section class="relative isolate flex flex-col overflow-hidden bg-navy-950 text-white"
         style="min-height: {{ $heroMinHeight }}; --hero-overlay: {{ $theme['heroOverlay'] / 100 }}"
         aria-roledescription="carousel" aria-label="BitTech highlights"
         x-data="{
             active: 0,
             paused: false,
             count: {{ count($slides) }},
             reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches || {{ $theme['heroMotion'] ? 'false' : 'true' }},
             go(i) { this.active = (i + this.count) % this.count },
             get autoplay() { return this.count > 1 && ! this.reduced && ! this.paused },
         }"
         @keydown.left="go(active - 1)" @keydown.right="go(active + 1)">

    {{-- ---------- Photos ---------- --}}
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        @foreach ($slides as $i => $slide)
            <div class="absolute inset-0 transition-opacity duration-[1400ms] ease-out {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}"
                 :class="active === {{ $i }} ? 'opacity-100' : 'opacity-0'">
                <img src="{{ $slide['url'] }}" alt="" decoding="async" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif
                     class="size-full object-cover {{ $i === 0 && $theme['heroMotion'] ? 'animate-ken-burns' : '' }}"
                     :class="active === {{ $i }} && ! reduced ? 'animate-ken-burns' : ''">
            </div>
        @endforeach
        <div @class(['absolute inset-0', 'hero-photo-shade' => ! $heroCenter, 'hero-photo-shade-center' => $heroCenter])></div>
        <div @class(['absolute inset-x-0 top-0 bg-gradient-to-b from-navy-950/60 to-transparent', 'h-40' => ! $heroUnderHeader, 'h-56' => $heroUnderHeader])
             style="opacity: {{ $heroUnderHeader ? 'max(var(--hero-overlay), 0.75)' : 'var(--hero-overlay)' }}"></div>
    </div>

    {{-- ---------- Message ---------- --}}
    <div @class(['container-x flex flex-1 flex-col justify-center pb-16 lg:pb-20', 'pt-16 lg:pt-20' => ! $heroUnderHeader, 'pt-[calc(76px+3rem)] lg:pt-[calc(76px+4.5rem)]' => $heroUnderHeader])>
        <div @class(['grid', 'mx-auto max-w-4xl text-center' => $heroCenter, 'max-w-3xl' => ! $heroCenter])>
            @foreach ($slides as $i => $slide)
                <div class="[grid-area:1/1]" @if ($i > 0) style="display: none" @endif
                     x-show="active === {{ $i }}"
                     x-transition:enter="transition duration-700 ease-out delay-200" x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:leave="transition duration-300 ease-in" x-transition:leave-end="opacity-0"
                     :aria-hidden="(active !== {{ $i }}).toString()">
                    <div @class(['flex items-center gap-4 text-xs font-semibold tracking-[0.25em] text-white/80 uppercase', 'justify-center' => $heroCenter, $i === 0 ? $heroAnim : ''])>
                        <span class="font-mono text-gold-300">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="h-px w-10 bg-white/40"></span>
                        <span>{{ $slide['eyebrow'] }}</span>
                    </div>

                    @if ($i === 0)
                        <h1 @class(['mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl xl:text-[4.25rem] [animation-delay:100ms]', $heroAnim])>
                            {{ $slide['title'] }} @if ($slide['accent'])<span class="text-gold-300">{{ $slide['accent'] }}</span>@endif
                        </h1>
                    @else
                        <p class="mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl xl:text-[4.25rem]">
                            {{ $slide['title'] }} @if ($slide['accent'])<span class="text-gold-300">{{ $slide['accent'] }}</span>@endif
                        </p>
                    @endif

                    @if ($slide['text'])
                        <p @class(['mt-6 max-w-2xl text-base leading-relaxed text-white/80 sm:text-lg [animation-delay:200ms]', 'mx-auto' => $heroCenter, $i === 0 ? $heroAnim : ''])>
                            {{ $slide['text'] }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($heroHasSearch)
            <div @class(['mt-10 max-w-4xl [animation-delay:300ms]', 'mx-auto w-full' => $heroCenter, $heroAnim])>
                @include('partials.hero.search', ['variant' => 'glass'])
            </div>
        @else
            <div @class(['mt-10 flex flex-wrap items-center gap-3 [animation-delay:300ms]', 'justify-center' => $heroCenter, $heroAnim])>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg shadow-lg shadow-brand-600/30">
                    Book a car <x-heroicon-m-arrow-right class="size-5" />
                </a>
                <a href="{{ route('rates') }}" wire:navigate class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-md hover:bg-white/15">
                    See our rates
                </a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="inline-flex items-center gap-2 px-2 py-2 text-sm font-semibold text-white/75 underline decoration-white/30 underline-offset-4 transition hover:text-white hover:decoration-white">
                        <x-heroicon-o-phone class="size-4" /> {{ $phone }}
                    </a>
                @endif
            </div>
        @endif

        @if ($theme['heroChips'])
            <ul @class(['mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-white/80', 'justify-center' => $heroCenter])>
                @foreach ($heroChips as $line)
                    <li class="inline-flex items-center gap-1.5"><x-heroicon-s-check-circle class="size-4 text-gold-300" />{{ $line }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- ---------- Steps / progress ---------- --}}
    @if (count($slides) > 1)
        <div class="border-t border-white/15 bg-navy-950/40 backdrop-blur-md">
            <div class="container-x flex items-stretch">
                <div class="grid flex-1" style="grid-template-columns: repeat({{ count($slides) }}, minmax(0, 1fr))" role="tablist" aria-label="Slides">
                    @foreach ($slides as $i => $slide)
                        <button type="button" role="tab" @click="go({{ $i }})" :aria-selected="(active === {{ $i }}).toString()"
                                class="group relative py-4 pr-4 text-left sm:py-5 {{ $i > 0 ? 'pl-4 sm:pl-8' : '' }}">
                            <span class="absolute inset-x-0 top-0 h-[2px] bg-white/10">
                                <template x-if="active === {{ $i }}">
                                    <span class="absolute inset-0 origin-left bg-gold-300"
                                          :style="autoplay ? 'animation: hero-progress {{ $ms }}ms linear forwards' : ''"
                                          @animationend="autoplay && go(active + 1)"></span>
                                </template>
                            </span>
                            <span class="flex items-baseline gap-3">
                                <span class="font-mono text-xs transition" :class="active === {{ $i }} ? 'text-gold-300' : 'text-white/40'">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="truncate text-sm font-bold transition sm:text-base" :class="active === {{ $i }} ? 'text-white' : 'text-white/55 group-hover:text-white/85'">{{ $slide['eyebrow'] ?: 'Slide '.($i + 1) }}</span>
                            </span>
                            @if ($slide['note'] ?? null)
                                <span class="mt-1 hidden truncate pl-8 text-sm transition md:block" :class="active === {{ $i }} ? 'text-white/70' : 'text-white/40'">{{ $slide['note'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <div class="flex items-center pl-4 sm:pl-8" x-show="! reduced">
                    <button type="button" @click="paused = ! paused"
                            class="flex size-10 items-center justify-center rounded-full border border-white/25 text-white transition hover:bg-white/10"
                            :aria-label="paused ? 'Play slideshow' : 'Pause slideshow'">
                        <x-heroicon-s-pause class="size-4" x-show="! paused" />
                        <x-heroicon-s-play class="size-4" x-show="paused" x-cloak />
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>
