@props(['title', 'subtitle' => null, 'narrow' => true])
<x-layouts.app :title="$title" noindex>
    <section class="pt-8 pb-20 sm:pt-12 sm:pb-28">
        <div @class(['container-x', 'max-w-lg' => $narrow])>
            <h1 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $title }}</h1>
            @if ($subtitle) <p class="mt-2 text-sm text-ink-600">{{ $subtitle }}</p> @endif
            <div class="mt-6"></div>
            @if (session('status'))
                <p role="status" class="mb-6 rounded-2xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</p>
            @endif
            {{ $slot }}
        </div>
    </section>
</x-layouts.app>
