{{-- Who the company serves, one photo card per client segment. --}}
<div {{ $attributes->class('grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4') }}>
    @foreach (\App\Support\CompanyProfile::SEGMENTS as $i => $segment)
        <article class="group relative flex min-h-80 flex-col justify-end overflow-hidden rounded-3xl bg-navy-900 text-white shadow-card" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
            <x-photo :path="$segment['image']" sizes="(max-width: 640px) 260px, 480px" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105" />
            <div class="absolute inset-0 bg-gradient-to-t from-navy-950 via-navy-950/80 to-navy-950/10"></div>
            <div class="relative p-6">
                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 text-on-brand shadow-glow"><x-dynamic-component :component="$segment['icon']" class="size-5" /></span>
                <h3 class="mt-4 text-lg font-extrabold">{{ $segment['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-white/80">{{ $segment['text'] }}</p>
            </div>
        </article>
    @endforeach

    {{-- The list is not a limit. --}}
    <article class="flex min-h-80 flex-col justify-end rounded-3xl bg-brand-600 p-6 text-on-brand shadow-card" data-reveal>
        <h3 class="text-2xl font-extrabold">Someone else?</h3>
        <p class="mt-2 text-sm leading-relaxed">These are examples, not a limit. If you have a need in any of our sectors, talk to us.</p>
        <a href="{{ route('contact') }}" wire:navigate.hover class="btn mt-5 self-start bg-white text-navy-900">Contact us <x-heroicon-m-arrow-right class="size-4" /></a>
    </article>
</div>
