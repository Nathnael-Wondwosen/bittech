<x-layouts.app :title="$title" :description="$description">
    <x-page-hero :title="$title" :crumbs="[$title => null]" />

    <div class="container-x pb-20 sm:pb-28">
        <article class="prose-content max-w-3xl">
            {!! safe_html($body) !!}
        </article>

        <p class="mt-12 max-w-3xl border-t border-ink-100 pt-6 text-sm text-ink-500">
            {{ setting('company_name') }} · {{ setting('address') }} ·
            <a href="{{ tel_href(setting('phone')) }}" class="font-semibold text-brand-700 hover:underline">{{ setting('phone') }}</a>
        </p>
    </div>
</x-layouts.app>
