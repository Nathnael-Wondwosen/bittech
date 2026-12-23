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
         aria-roledescription="carousel" aria-label="Our business sectors"
         x-data="{
             active: 0,
             previous: null,
             paused: false,
             count: {{ count($slides) }},
             // Autoplay stops only for visitors who ask their device for less motion.
             reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
             zoom: @js((bool) $theme['heroMotion']),
             touchX: null,
             // Photos load one ahead of the slide in view, starting once the page itself has loaded.
             wanted: [0],
             want(i) {
                 i = (i + this.count) % this.count
                 if (! this.wanted.includes(i)) this.wanted.push(i)
             },
             init() {
                 if (document.readyState === 'complete') this.want(1)
                 else window.addEventListener('load', () => this.want(1), { once: true })
             },
             // Autoplay: on a slow connection, stay on this slide until the next photo is there.
             advance() {
                 const from = this.active
                 const move = () => this.active === from && this.go(from + 1)
                 this.want(from + 1)
                 this.$nextTick(() => {
                     const photo = this.$root.querySelectorAll('[data-slide-photo]')[(from + 1) % this.count]
                     if (! photo || photo.complete) return move()
                     photo.addEventListener('load', move, { once: true })
                     photo.addEventListener('error', move, { once: true })
                 })
             },
             go(i) {
                 const next = (i + this.count) % this.count
                 if (next === this.active) return
                 this.want(next)
                 this.want(next + 1)
                 // The outgoing photo keeps its zoom while it fades out, so it never snaps back.
                 this.previous = this.active
                 this.active = next
                 clearTimeout(this.fadeTimer)
                 this.fadeTimer = setTimeout(() => this.previous = null, 1500)
             },
             get autoplay() { return this.count > 1 && ! this.reduced },
             swipeStart(e) { this.touchX = e.changedTouches[0].clientX },
             swipeEnd(e) {
                 if (this.touchX === null) return
                 const dx = e.changedTouches[0].clientX - this.touchX
                 this.touchX = null
                 if (Math.abs(dx) > 50) this.go(this.active + (dx < 0 ? 1 : -1))
             },
         }"
         @keydown.left="go(active - 1)" @keydown.right="go(active + 1)"
         @touchstart.passive="swipeStart($event)" @touchend.passive="swipeEnd($event)">

    {{-- ---------- Photos: crossfade, with a slow zoom on the photo in view ---------- --}}
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        @foreach ($slides as $i => $slide)
            <div class="absolute inset-0 overflow-hidden transition-opacity duration-[1400ms] ease-out {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}"
                 style="{{ photo_preview($slide['url'], $slide['focus'] ?? 'center') }}"
                 :class="{ 'opacity-100': active === {{ $i }}, 'opacity-0': active !== {{ $i }} }">
                <img alt="" data-slide-photo decoding="async" @if ($slide['sizes']) sizes="{{ $slide['sizes'] }}" @endif
                     @if ($i === 0)
                         src="{{ $slide['url'] }}" @if ($slide['srcset']) srcset="{{ $slide['srcset'] }}" @endif fetchpriority="high"
                     @else
                         data-src="{{ $slide['url'] }}" :src="wanted.includes({{ $i }}) && $el.dataset.src" fetchpriority="low"
                         @if ($slide['srcset']) data-srcset="{{ $slide['srcset'] }}" :srcset="wanted.includes({{ $i }}) && $el.dataset.srcset" @endif
                     @endif
                     @if ($slide['focus']) style="object-position: {{ $slide['focus'] }}" @endif
                     class="size-full object-cover {{ $i === 0 && $theme['heroMotion'] ? 'animate-ken-burns' : '' }}"
                     :class="{ 'animate-ken-burns': zoom && ! reduced && (active === {{ $i }} || previous === {{ $i }}) }">
            </div>
        @endforeach
        <div @class(['absolute inset-0', 'hero-photo-shade' => ! $heroCenter, 'hero-photo-shade-center' => $heroCenter])></div>
        <div @class(['absolute inset-x-0 top-0 bg-gradient-to-b from-navy-950/60 to-transparent', 'h-40' => ! $heroUnderHeader, 'h-56' => $heroUnderHeader])
             style="opacity: {{ $heroUnderHeader ? 'max(var(--hero-overlay), 0.75)' : 'var(--hero-overlay)' }}"></div>
    </div>

    {{-- ---------- Message: each slide's text slides in again, line by line ---------- --}}
    <div @class(['container-x flex flex-1 flex-col justify-center pb-16 lg:pb-20', 'pt-16 lg:pt-20' => ! $heroUnderHeader, 'pt-[calc(76px+3rem)] lg:pt-[calc(76px+4.5rem)]' => $heroUnderHeader])>
        <div @class(['grid', 'mx-auto max-w-4xl text-center' => $heroCenter, 'max-w-3xl' => ! $heroCenter])
             aria-live="polite">
            @foreach ($slides as $i => $slide)
                @php $in = $theme['heroMotion'] ? 'hero-in' : ''; @endphp
                <div class="[grid-area:1/1]" @if ($i > 0) style="display: none" @endif
                     x-show="active === {{ $i }}"
                     @unless ($theme['heroMotion'])
                         x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0"
                     @endunless
                     x-transition:leave="transition duration-300 ease-in" x-transition:leave-end="opacity-0"
                     :aria-hidden="(active !== {{ $i }}).toString()">
                    <div @class(['flex items-center gap-4 text-xs font-semibold tracking-[0.25em] text-white/80 uppercase', 'justify-center' => $heroCenter, $in])>
                        <span class="font-mono text-gold-300">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="h-px w-10 bg-white/40"></span>
                        <span>{{ $slide['eyebrow'] }}</span>
                    </div>

                    @if ($i === 0)
                        <h1 @class(['mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl xl:text-[4.25rem]', $in]) style="--hero-in-delay: 120ms">
                            {{ $slide['title'] }} @if ($slide['accent'])<span class="text-gold-300">{{ $slide['accent'] }}</span>@endif
                        </h1>
                    @else
                        <p @class(['mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl xl:text-[4.25rem]', $in]) style="--hero-in-delay: 120ms">
                            {{ $slide['title'] }} @if ($slide['accent'])<span class="text-gold-300">{{ $slide['accent'] }}</span>@endif
                        </p>
                    @endif

                    @if ($slide['text'])
                        <p @class(['mt-6 max-w-2xl text-base leading-relaxed text-white/80 sm:text-lg', 'mx-auto' => $heroCenter, $in]) style="--hero-in-delay: 240ms">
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
                <a href="{{ route('services') }}" wire:navigate.hover class="btn btn-primary btn-lg shadow-lg shadow-brand-600/30">
                    Our services <x-heroicon-m-arrow-right class="size-5" />
                </a>
                <a href="{{ route('contact') }}" wire:navigate.hover class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-md hover:bg-white/15">
                    Contact us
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
        {{-- A plain tint, not a backdrop blur: a blur would be redrawn every frame over the zooming photo. --}}
        <div class="border-t border-white/15 bg-navy-950/60">
            <div class="container-x flex items-stretch">
                <div class="flex min-w-0 flex-1" role="tablist" aria-label="Slides">
                    @foreach ($slides as $i => $slide)
                        <button type="button" role="tab" @click="go({{ $i }})" :aria-selected="(active === {{ $i }}).toString()"
                                class="group relative min-w-0 flex-1 py-4 pr-4 text-left transition-[flex-grow] duration-500 sm:py-5 {{ $i > 0 ? 'pl-4 sm:pl-8' : '' }}"
                                :class="active === {{ $i }} && 'max-lg:grow-[4]'">
                            <span class="absolute inset-x-0 top-0 h-[2px] bg-white/10">
                                <template x-if="active === {{ $i }}">
                                    {{-- The bar is the timer: when it fills, the next slide comes in. --}}
                                    <span class="hero-progress absolute inset-0 origin-left bg-gold-300"
                                          :class="{ 'is-running': autoplay, 'is-paused': paused }"
                                          style="--hero-progress-ms: {{ $ms }}ms"
                                          @animationend="autoplay && advance()"></span>
                                </template>
                            </span>
                            <span class="flex items-baseline gap-3">
                                <span class="font-mono text-xs transition" :class="active === {{ $i }} ? 'text-gold-300' : 'text-white/40'">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="truncate text-sm font-bold transition sm:text-base" :class="active === {{ $i }} ? 'text-white' : 'text-white/55 group-hover:text-white/85 max-lg:hidden'">{{ $slide['eyebrow'] ?: 'Slide '.($i + 1) }}</span>
                            </span>
                            @if ($slide['note'] ?? null)
                                <span class="mt-1 hidden truncate pl-8 text-sm transition lg:block" :class="active === {{ $i }} ? 'text-white/70' : 'text-white/40'">{{ $slide['note'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <div class="flex items-center pl-4 sm:pl-8" x-show="autoplay">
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
