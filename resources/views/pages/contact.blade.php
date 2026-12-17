@php
    $lat = setting('map_latitude');
    $lng = setting('map_longitude');
    $hours = (array) setting('opening_hours', []);
@endphp

<x-layouts.app title="Contact Us" :description="'Contact '.setting('company_name').' — '.setting('address').'. Call '.setting('phone').' or send us a message.'">
    <x-page-hero
        eyebrow="Contact"
        title="We'd love to hear from you"
        subtitle="Questions about a vehicle, a long-term rental or one of our services? Send a message or reach us directly."
        :crumbs="['Contact' => null]"
    />

    <section class="pb-20 sm:pb-28">
        <div class="container-x grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="lg:col-span-7" data-reveal>
                <livewire:contact-form :vehicle="$vehicle" :service="$service" />
            </div>

            <div class="space-y-4 lg:col-span-5" data-reveal style="--reveal-delay: 100ms">
                <div class="card divide-y divide-ink-100">
                    <a href="{{ tel_href(setting('phone')) }}" class="group flex items-center gap-4 p-5 transition hover:bg-ink-50/60">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-heroicon-o-phone class="size-6" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-semibold text-ink-500">Call us</span>
                            <span class="block font-bold text-ink-950">{{ setting('phone') }}</span>
                        </span>
                        <x-heroicon-m-arrow-up-right class="size-5 text-ink-300 transition group-hover:text-brand-600" />
                    </a>
                    @if ($wa = whatsapp_url('Hello Bittech!'))
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="group flex items-center gap-4 p-5 transition hover:bg-ink-50/60">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><x-heroicon-o-chat-bubble-oval-left class="size-6" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold text-ink-500">WhatsApp</span>
                                <span class="block font-bold text-ink-950">Chat with us</span>
                            </span>
                            <x-heroicon-m-arrow-up-right class="size-5 text-ink-300 transition group-hover:text-emerald-600" />
                        </a>
                    @endif
                    <a href="mailto:{{ setting('email') }}" class="group flex items-center gap-4 p-5 transition hover:bg-ink-50/60">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-heroicon-o-envelope class="size-6" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-semibold text-ink-500">Email</span>
                            <span class="block truncate font-bold text-ink-950">{{ setting('email') }}</span>
                        </span>
                        <x-heroicon-m-arrow-up-right class="size-5 text-ink-300 transition group-hover:text-brand-600" />
                    </a>
                </div>

                <div class="card p-6">
                    <h2 class="flex items-center gap-2 font-bold text-ink-950"><x-heroicon-o-clock class="size-5 text-brand-600" /> Opening hours</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        @foreach ($hours as $row)
                            <div class="flex flex-wrap justify-between gap-x-4">
                                <dt class="text-ink-600">{{ $row['days'] ?? '' }}</dt>
                                <dd class="font-semibold whitespace-nowrap text-ink-900">{{ $row['hours'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="card overflow-hidden">
                    <div class="p-6">
                        <h2 class="flex items-center gap-2 font-bold text-ink-950"><x-heroicon-o-map-pin class="size-5 text-brand-600" /> Head office</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ setting('address') }}</p>
                        <p class="mt-3 text-xs text-ink-500">Reg. No. <span class="font-mono font-semibold text-ink-800">{{ setting('registration_no') }}</span></p>
                    </div>
                    @if ($lat && $lng)
                        <div class="relative aspect-[4/3] bg-ink-100">
                            <iframe
                                src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z=16&output=embed"
                                class="absolute inset-0 size-full border-0"
                                loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
                                title="Map showing our office location"></iframe>
                        </div>
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $lat }},{{ $lng }}" target="_blank" rel="noopener"
                           class="flex items-center justify-center gap-2 border-t border-ink-100 p-4 text-sm font-bold text-brand-700 transition hover:bg-ink-50">
                            <x-heroicon-o-map class="size-5" /> Get directions
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
