<x-layouts.app title="Photo credits" description="Authors and licences of the photos used on this website.">
    <x-page-hero title="Photo credits" subtitle="Photos taken in Ethiopia, used under their free licences. They have been cropped and resized." :crumbs="['Photo credits' => null]" />

    <section class="section">
        <ul class="container-x grid max-w-3xl gap-3">
            @foreach (config('photo-credits') as $photo)
                <li class="rounded-2xl bg-white p-5 text-sm text-ink-600 shadow-card ring-1 ring-navy-100">
                    <span class="block font-bold text-navy-900">{{ $photo['title'] }}</span>
                    By {{ $photo['author'] }},
                    <a href="{{ $photo['licence_url'] }}" target="_blank" rel="noopener license" class="font-semibold text-brand-700 underline">{{ $photo['licence'] }}</a>,
                    <a href="{{ $photo['source'] }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline">source</a>
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.app>
