{{-- Hero: "Split with photo card" — light layout, message left, framed photo right. --}}
@php
    use Illuminate\Support\Number;

    $media = $heroVehicle?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $photo = $heroImage ?: $media?->getUrl('large') ?: asset('images/sections/hero-backdrop.jpg');
    $script = setting('hero_script');
@endphp

<section class="relative isolate overflow-hidden bg-white" style="--hero-overlay: {{ $theme['heroOverlay'] / 100 }}">
    <div class="bg-dots absolute inset-y-0 right-0 -z-10 hidden w-1/2 opacity-70 [mask-image:linear-gradient(to_left,black,transparent)] lg:block" aria-hidden="true"></div>
    <div class="absolute -top-40 -left-40 -z-10 size-[28rem] rounded-full bg-brand-100/50 blur-3xl" aria-hidden="true"></div>

    <div class="container-x grid grid-cols-1 items-center gap-12 py-14 lg:grid-cols-12 lg:gap-16 lg:py-20" style="min-height: {{ $heroMinHeight }}">
        {{-- Copy --}}
        <div class="lg:col-span-6">
            <span @class(['eyebrow', $heroAnim])>
                <span class="size-1.5 rounded-full bg-brand-600"></span> Car rental in Addis Ababa
            </span>
            <h1 @class(['mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight text-navy-900 [animation-delay:80ms] sm:text-5xl xl:text-[3.6rem]', $heroAnim])>
                {{ setting('hero_title', 'BitTech Car Rental') }}
                @if ($script)
                    <span class="mt-1 block font-script text-[0.8em] font-bold tracking-normal text-brand-600">{{ $script }}</span>
                @endif
            </h1>
            <p @class(['mt-6 max-w-xl text-base leading-relaxed text-ink-600 [animation-delay:160ms] sm:text-lg', $heroAnim])>
                {{ setting('hero_subtitle') }}
            </p>

            <div @class(['mt-9 flex flex-wrap items-center gap-3 [animation-delay:240ms]', $heroAnim])>
                <a href="{{ route('vehicles.index') }}" wire:navigate class="btn btn-primary btn-lg">
                    Book a car <x-heroicon-m-arrow-right class="size-5" />
                </a>
                <a href="{{ route('rates') }}" wire:navigate class="btn btn-outline btn-lg">See our rates</a>
                @if ($phone)
                    <a href="{{ tel_href($phone) }}" class="inline-flex items-center gap-2 px-2 py-2 text-sm font-bold text-navy-800 transition hover:text-brand-600">
                        <x-heroicon-o-phone class="size-4" /> {{ $phone }}
                    </a>
                @endif
            </div>

            @if ($theme['heroChips'])
                <ul @class(['mt-8 grid max-w-md grid-cols-2 gap-x-4 gap-y-2.5 text-sm font-medium text-ink-700 [animation-delay:300ms]', $heroAnim])>
                    @foreach ($heroChips as $line)
                        <li class="flex items-center gap-2"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-600" />{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Photo card --}}
        <div @class(['relative lg:col-span-6 [animation-delay:120ms]', $heroAnim])>
            <div class="absolute -inset-4 -z-10 rotate-2 rounded-[2.5rem] bg-navy-900/[0.04] ring-1 ring-navy-100" aria-hidden="true"></div>
            <div class="relative overflow-hidden rounded-4xl bg-navy-900 shadow-lift ring-1 ring-navy-800">
                <img src="{{ $photo }}" alt="{{ $heroVehicle?->full_name ?? 'BitTech rental car' }}" fetchpriority="high" decoding="async"
                     @class(['aspect-[4/3] w-full object-cover', 'animate-ken-burns' => $theme['heroMotion']])>
                <div class="absolute inset-0 bg-gradient-to-t from-navy-950/85 via-navy-950/10 to-transparent" style="opacity: var(--hero-overlay)"></div>

                @if ($heroVehicle)
                    <a href="{{ route('vehicles.show', $heroVehicle) }}" wire:navigate
                       class="absolute top-5 left-5 rounded-2xl bg-navy-950/70 px-5 py-4 text-white shadow-lg ring-1 ring-white/15 backdrop-blur-md transition hover:bg-navy-950/80 sm:top-6 sm:left-6">
                        <span class="block text-[11px] font-bold tracking-wider text-gold-300 uppercase">{{ $heroVehicle->make }} {{ $heroVehicle->model }}</span>
                        <span class="mt-1 block text-2xl font-extrabold tracking-tight">{{ Number::format((float) $heroVehicle->daily_rate) }} <span class="text-sm font-semibold text-white/70">ETB / day</span></span>
                    </a>
                @endif

                <div class="absolute inset-x-5 bottom-5 flex items-end justify-between gap-4 text-white sm:inset-x-6 sm:bottom-6">
                    <div>
                        <p class="flex items-center gap-1.5 text-xs font-bold tracking-wider text-gold-300 uppercase">
                            <x-heroicon-s-map-pin class="size-3.5" /> Addis Ababa
                        </p>
                        <p class="mt-1 text-sm font-medium text-white/90">Self-drive or with a professional driver</p>
                    </div>
                    <span class="hidden shrink-0 rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur-sm sm:inline-block">
                        Daily · Weekly · Monthly
                    </span>
                </div>
            </div>
        </div>

        @if ($heroHasSearch)
            <div class="lg:col-span-12">
                @include('partials.hero.search', ['variant' => 'light'])
            </div>
        @endif
    </div>
</section>
