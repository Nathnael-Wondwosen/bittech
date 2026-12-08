{{-- Header band at the top of inner pages: the same red → navy sweep as the home hero. --}}
@props(['eyebrow' => null, 'title', 'subtitle' => null, 'crumbs' => []])

<section class="relative overflow-hidden bg-hero text-white">
    <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-40 mask-fade-b"></div>

    <div class="container-x relative pt-10 pb-20 sm:pt-12 sm:pb-24">
        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mb-5">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm text-white/75">
                    <li><a href="{{ route('home') }}" wire:navigate class="hover:text-white">Home</a></li>
                    @foreach ($crumbs as $label => $url)
                        <li class="flex items-center gap-1.5">
                            <x-heroicon-m-chevron-right class="size-4 text-white/50" />
                            @if ($url)
                                <a href="{{ $url }}" wire:navigate class="hover:text-white">{{ $label }}</a>
                            @else
                                <span class="font-semibold text-white" aria-current="page">{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($eyebrow)
            <p class="inline-flex animate-fade-up rounded-full bg-white/15 px-3.5 py-1.5 text-[11px] font-bold tracking-[0.14em] uppercase ring-1 ring-white/25">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-4 max-w-3xl animate-fade-up text-4xl font-extrabold tracking-tight [animation-delay:60ms] sm:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-4 max-w-2xl animate-fade-up text-lg text-white/85 [animation-delay:120ms]">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>

    <svg class="absolute inset-x-0 bottom-0 h-10 w-full text-white sm:h-14" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 80V44C360 84 900 56 1440 0v80Z" fill="currentColor" />
    </svg>
</section>
