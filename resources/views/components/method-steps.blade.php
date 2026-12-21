{{-- The company's four-step way of working. --}}
<ol {{ $attributes->class('grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4') }}>
    @foreach (\App\Support\CompanyProfile::METHOD as $i => $step)
        <li class="rounded-3xl bg-white p-6 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 90 }}ms">
            <span class="flex size-11 items-center justify-center rounded-full bg-brand-600 text-base font-extrabold text-on-brand shadow-glow">{{ $i + 1 }}</span>
            <h3 class="mt-5 font-extrabold text-navy-900">{{ $step['title'] }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $step['text'] }}</p>
        </li>
    @endforeach
</ol>
