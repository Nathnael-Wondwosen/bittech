{{-- Hero: "Search first" — centred message over a photo, availability search front and centre. --}}
@php
    // Own background (Website → Appearance → Hero); the Signature layout's hero image is a cut-out car.
    $photo = \App\Support\Theme\Theme::heroPhoto($theme);
    $focus = $photo['own'] ? 'center' : '64% 70%';
    $script = setting('hero_script');
@endphp

<section class="relative isolate overflow-hidden bg-navy-950 text-white" style="--hero-overlay: {{ $theme['heroOverlay'] / 100 }}">
    <img src="{{ $photo['url'] }}" @if ($photo['srcset']) srcset="{{ $photo['srcset'] }}" sizes="{{ $photo['sizes'] }}" @endif
         alt="" fetchpriority="high" decoding="async" style="object-position: {{ $focus }}; {{ photo_preview($photo['url'], $focus) }}"
         @class(['absolute inset-0 -z-10 size-full object-cover', 'animate-ken-burns' => $theme['heroMotion']])>
    <div class="hero-photo-shade-center absolute inset-0 -z-10"></div>

    <div @class([
        'container-x flex flex-col items-center justify-center text-center',
        'pt-16 lg:pt-20' => ! $heroUnderHeader,
        'pt-[calc(76px+3rem)] lg:pt-[calc(76px+4rem)]' => $heroUnderHeader,
        'pb-32 sm:pb-36 lg:pb-44' => $theme['heroCurve'],
        'pb-16 lg:pb-24' => ! $theme['heroCurve'],
    ]) style="min-height: {{ $heroMinHeight }}">
        <p @class(['inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold tracking-[0.2em] text-white/85 uppercase ring-1 ring-white/20 backdrop-blur-md', $heroAnim])>
            <span class="size-2 rounded-full bg-brand-500"></span>
            {{ setting('company_name') }}
        </p>

        <h1 @class(['mt-6 max-w-4xl text-4xl leading-[1.04] font-extrabold tracking-tight [animation-delay:80ms] sm:text-6xl lg:text-7xl', $heroAnim])>
            {{ setting('hero_title') }}
        </h1>
        @if ($script)
            <p @class(['mt-2 font-script text-3xl font-bold text-gold-300 [animation-delay:140ms] sm:text-5xl', $heroAnim])>{{ $script }}</p>
        @endif
        <p @class(['mx-auto mt-6 max-w-2xl text-base leading-relaxed text-white/80 [animation-delay:200ms] sm:text-lg', $heroAnim])>
            {{ setting('hero_subtitle') }}
        </p>

        @if ($heroHasSearch)
            <div @class(['mt-10 w-full max-w-4xl [animation-delay:260ms]', $heroAnim])>
                @include('partials.hero.search', ['variant' => 'glass'])
            </div>
        @else
            <div @class(['mt-10 flex flex-wrap justify-center gap-3 [animation-delay:260ms]', $heroAnim])>
                <a href="{{ route('services') }}" wire:navigate.hover class="btn btn-primary btn-lg shadow-lg shadow-brand-600/30">
                    Our services <x-heroicon-m-arrow-right class="size-5" />
                </a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-lg bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-md hover:bg-white/15">
                        <x-heroicon-o-phone class="size-5" /> {{ $phone }}
                    </a>
                @endif
            </div>
        @endif

        @if ($theme['heroChips'])
            <ul @class(['mt-8 flex flex-wrap justify-center gap-2 text-sm text-white/90 [animation-delay:320ms]', $heroAnim])>
                @foreach ($heroChips as $line)
                    <li class="inline-flex items-center gap-1.5 rounded-full bg-white/[0.07] px-3.5 py-1.5 ring-1 ring-white/15 backdrop-blur-sm">
                        <x-heroicon-s-check-circle class="size-4 text-brand-400" />{{ $line }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($theme['heroCurve'])
        <svg class="absolute inset-x-0 bottom-0 h-16 w-full text-white sm:h-24 lg:h-32" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 160V96C320 170 760 120 1080 56 1240 24 1360 8 1440 0v160Z" fill="currentColor" />
        </svg>
    @endif
</section>
