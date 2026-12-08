{{-- Compact header band used at the top of inner pages. --}}
@props(['eyebrow' => null, 'title', 'subtitle' => null, 'crumbs' => []])

<section class="relative -mt-[72px] overflow-hidden pt-[72px]">
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-brand-50/80 to-white"></div>
    <div class="pointer-events-none absolute inset-0 bg-grid mask-fade-b opacity-50"></div>
    <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-brand-300/25 blur-3xl"></div>

    <div class="container-x relative pt-10 pb-10 sm:pt-14 sm:pb-12">
        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mb-5">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm text-ink-500">
                    <li><a href="{{ route('home') }}" wire:navigate class="hover:text-ink-900">Home</a></li>
                    @foreach ($crumbs as $label => $url)
                        <li class="flex items-center gap-1.5">
                            <x-heroicon-m-chevron-right class="size-4 text-ink-300" />
                            @if ($url)
                                <a href="{{ $url }}" wire:navigate class="hover:text-ink-900">{{ $label }}</a>
                            @else
                                <span class="font-semibold text-ink-800" aria-current="page">{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($eyebrow)
            <p class="eyebrow animate-fade-up">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-4 max-w-3xl animate-fade-up text-4xl font-extrabold tracking-tight text-ink-950 [animation-delay:60ms] sm:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-4 max-w-2xl animate-fade-up text-lg text-ink-600 [animation-delay:120ms]">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
