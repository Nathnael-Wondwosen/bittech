{{--
    Header band at the top of inner pages. Deep navy, matching the home hero;
    pass $photo (a path in public/images) or $image (a URL) to show a photo behind it, darkened on the left for the text.
--}}
@props(['eyebrow' => null, 'title', 'subtitle' => null, 'crumbs' => [], 'image' => null, 'photo' => null, 'srcset' => null, 'position' => 'center'])

@php
    $image = $photo ? asset($photo) : $image;
    $srcset = $photo ? photo_srcset($photo) : $srcset;
@endphp

<section @class(['relative overflow-hidden text-white', 'bg-hero' => ! $image, 'bg-navy-950' => $image])>
    @if ($image)
        <img src="{{ $image }}" @if ($srcset) srcset="{{ $srcset }}" sizes="(max-width: 640px) 65vw, 100vw" @endif alt="" fetchpriority="high" decoding="async"
             class="absolute inset-0 size-full animate-[hero-zoom_14s_ease-out_both] object-cover motion-reduce:animate-none"
             style="object-position: {{ $position }}; {{ photo_preview($image, $position) }}">
        <div class="hero-photo-shade absolute inset-0"></div>
    @else
        <div class="pointer-events-none absolute inset-0 bg-grid-light opacity-[0.12] mask-fade-b"></div>
    @endif

    <div @class(['container-x relative pt-12 pb-24 sm:pt-16 sm:pb-28', 'lg:pt-24 lg:pb-36' => $image])>
        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mb-6 animate-fade-up">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm text-white/70">
                    <li><a href="{{ route('home') }}" wire:navigate.hover class="transition hover:text-white">Home</a></li>
                    @foreach ($crumbs as $label => $url)
                        <li class="flex items-center gap-1.5">
                            <x-heroicon-m-chevron-right class="size-4 text-white/40" />
                            @if ($url)
                                <a href="{{ $url }}" wire:navigate.hover class="transition hover:text-white">{{ $label }}</a>
                            @else
                                <span class="font-semibold text-white" aria-current="page">{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($eyebrow)
            <p class="inline-flex animate-fade-up items-center gap-3 text-xs font-bold tracking-[0.3em] text-white/75 uppercase">
                <span class="h-0.5 w-8 rounded-full bg-brand-500"></span>{{ $eyebrow }}
            </p>
        @endif
        <h1 class="mt-4 max-w-3xl animate-fade-up text-4xl leading-[1.08] font-extrabold tracking-tight text-balance [animation-delay:60ms] sm:text-5xl lg:text-[3.4rem]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-5 max-w-2xl animate-fade-up text-lg leading-relaxed text-white/75 [animation-delay:120ms]">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>

    <svg class="absolute inset-x-0 bottom-0 h-10 w-full text-white sm:h-14" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 80V44C360 84 900 56 1440 0v80Z" fill="currentColor" />
    </svg>
</section>
