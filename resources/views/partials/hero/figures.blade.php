{{-- Key figures strip under the hero (Website → Appearance → Hero → Key figures). --}}
@php
    $figures = \App\Support\Theme\Theme::figures($theme);
    $cols = match (count($figures)) { 4 => 'lg:grid-cols-4', 3 => 'lg:grid-cols-3', default => '' };
@endphp

@if ($figures)
    <section class="border-b border-ink-100 bg-white" aria-label="Key figures">
        <div class="container-x py-10 sm:py-12">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-8 {{ $cols }} lg:gap-0">
                @foreach ($figures as $i => $figure)
                    <div @class(['flex flex-col-reverse', 'lg:border-l lg:border-ink-200 lg:pl-10' => $i > 0])>
                        <dt class="mt-1.5 text-sm text-ink-500">{{ $figure['label'] }}</dt>
                        <dd class="text-3xl font-extrabold tracking-tight text-navy-900 sm:text-4xl">{{ $figure['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
