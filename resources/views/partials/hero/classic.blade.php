{{-- Hero: "Signature" — the original BitTech banner. Options from Website → Appearance → Hero. --}}
@php
    use Illuminate\Support\Number;
@endphp

<section @class(['relative overflow-hidden text-white', 'bg-hero' => ! $heroImage, 'bg-navy-950' => $heroImage])
         style="--hero-overlay: {{ $theme['heroOverlay'] / 100 }}">
    @if ($heroImage)
        {{-- Real photo, uploaded under Website settings → Home page → Hero photo --}}
        <img src="{{ $heroImage }}" alt="" fetchpriority="high" decoding="async"
             @class(['absolute inset-0 size-full object-cover object-[70%_center]', 'animate-ken-burns' => $theme['heroMotion']])>
        <div @class(['absolute inset-0', 'hero-photo-shade' => ! $heroCenter, 'hero-photo-shade-center' => $heroCenter])></div>
    @else
        <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-[0.12] mask-fade-b"></div>
    @endif

    <div @class([
        'container-x relative grid items-center gap-8 pt-10 sm:gap-12 sm:pt-14 lg:pt-20',
        'pb-20 sm:pb-32 lg:pb-40' => $theme['heroCurve'],
        'pb-14 sm:pb-16 lg:pb-20' => ! $theme['heroCurve'],
        'lg:grid-cols-[1.05fr_1fr]' => ! $heroImage && ! $heroCenter,
    ]) @if ($heroImage) style="min-height: {{ $heroMinHeight }}" @endif>
        {{-- Copy --}}
        <div @class(['text-center', 'mx-auto max-w-3xl' => $heroCenter, 'max-w-xl lg:text-left' => ! $heroCenter])>
            <p @class([$heroAnim, 'inline-flex items-center gap-3 text-xs font-bold tracking-[0.3em] text-white/75 uppercase sm:text-sm'])>
                <span class="h-0.5 w-8 rounded-full bg-brand-500"></span>Welcome to
                @if ($heroCenter)<span class="h-0.5 w-8 rounded-full bg-brand-500"></span>@endif
            </p>
            <h1 @class([$heroAnim, 'mt-4 text-4xl leading-[1.05] font-extrabold tracking-tight [animation-delay:60ms] sm:text-5xl', 'xl:text-[3.6rem]' => ! $heroCenter, 'lg:text-6xl xl:text-7xl' => $heroCenter])>
                {{ setting('hero_title', 'BitTech Car Rental') }}
            </h1>
            @if ($script = setting('hero_script'))
                <p @class([$heroAnim, 'mt-2 font-script text-3xl font-bold text-gold-300 [animation-delay:120ms] sm:text-4xl'])>{{ $script }}</p>
            @endif
            <p @class([$heroAnim, 'mx-auto mt-5 max-w-lg text-base leading-relaxed text-white/75 [animation-delay:160ms]', 'lg:mx-0' => ! $heroCenter])>
                {{ setting('hero_subtitle') }}
            </p>

            @if ($theme['heroChips'])
                <ul @class([$heroAnim, 'mt-7 flex flex-wrap justify-center gap-2 text-sm text-white/90 [animation-delay:200ms]', 'lg:justify-start' => ! $heroCenter])>
                    @foreach ($heroChips as $line)
                        <li class="inline-flex items-center gap-1.5 rounded-full bg-white/[0.07] px-3.5 py-1.5 ring-1 ring-white/15 backdrop-blur-sm">
                            <x-heroicon-s-check-circle class="size-4 text-brand-400" />{{ $line }}
                        </li>
                    @endforeach
                </ul>
            @endif

            <div @class([$heroAnim, 'mt-7 flex flex-wrap justify-center gap-2.5 sm:mt-9 sm:gap-3 [animation-delay:240ms]', 'lg:justify-start' => ! $heroCenter])>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg max-sm:flex-1 shadow-lg shadow-brand-600/30">
                    Book a car <x-heroicon-m-arrow-right class="size-5" />
                </a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="btn btn-lg max-sm:flex-1 bg-white/[0.08] text-white ring-1 ring-white/25 backdrop-blur-sm hover:bg-white/15">
                        <x-heroicon-o-phone class="size-5" /> <span class="sm:hidden">Call</span><span class="hidden sm:inline">{{ $phone }}</span>
                    </a>
                @endif
            </div>

            @if ($social && $theme['heroSocial'])
                <div @class(['mt-8 hidden items-center gap-3 text-xs font-semibold text-white/60 lg:flex', 'justify-center' => $heroCenter])>
                    Follow us
                    @foreach ($social as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}"
                           class="flex size-7 items-center justify-center rounded-full bg-white/10 text-[10px] font-bold uppercase ring-1 ring-white/20 transition hover:bg-white hover:text-brand-600">{{ substr($network, 0, 2) }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Cars (only without a photo) --}}
        @if (! $heroImage && ! $heroCenter)
            <div @class([$heroAnim, 'relative [animation-delay:200ms]'])>
                <div class="absolute inset-x-6 bottom-6 h-1/2 rounded-full bg-navy-500/30 blur-3xl"></div>
                <x-car-visual :vehicle="$heroVehicle" pair eager dark class="relative mx-auto w-full max-w-xl lg:max-w-none" />
                @if ($heroVehicle?->hasMedia(\App\Models\Vehicle::MEDIA_GALLERY))
                    <a href="{{ route('vehicles.show', $heroVehicle) }}" wire:navigate
                       class="absolute -bottom-3 left-2 flex items-center gap-2.5 rounded-2xl bg-white px-3.5 py-2.5 text-navy-900 shadow-lift transition hover:-translate-y-0.5 sm:-bottom-5 sm:left-8 sm:gap-3 sm:px-4 sm:py-3">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600 sm:size-10"><x-heroicon-o-key class="size-4.5 sm:size-5" /></span>
                        <span class="leading-tight">
                            <span class="block text-xs font-extrabold sm:text-sm">{{ $heroVehicle->make }} {{ $heroVehicle->model }}</span>
                            <span class="block text-[11px] text-ink-500 sm:text-xs">From <strong class="text-brand-600">{{ Number::format((float) $heroVehicle->daily_rate) }} ETB</strong> / day</span>
                        </span>
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($theme['heroCurve'])
        {{-- White sweep --}}
        <svg class="absolute inset-x-0 bottom-0 h-16 w-full text-white sm:h-24 lg:h-32" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 160V96C320 170 760 120 1080 56 1240 24 1360 8 1440 0v160Z" fill="currentColor" />
        </svg>
    @endif
</section>
