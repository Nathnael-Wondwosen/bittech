@php
    $phone = setting('phone');
    $wa = whatsapp_url('Hello BitTech, I need help with my booking.');
@endphp

<x-layouts.app title="Check My Booking" description="Check the status of your BitTech car rental booking with your booking reference and phone number." noindex>
    <x-page-hero
        eyebrow="My booking"
        title="Check your booking"
        subtitle="See whether your request is confirmed, and the dates, vehicle and total, any time."
        :crumbs="['Check My Booking' => null]"
    />

    <section class="pt-12 pb-20 sm:pt-16 sm:pb-28">
        <div class="container-x grid grid-cols-1 gap-10 lg:grid-cols-[1.6fr_1fr]">
            <div>
                <livewire:booking-lookup />
            </div>

            <aside class="space-y-5">
                <div class="rounded-3xl bg-navy-50/70 p-6 ring-1 ring-navy-100">
                    <h2 class="flex items-center gap-2 font-extrabold text-navy-900"><x-heroicon-o-question-mark-circle class="size-5 text-brand-600" /> Where is my reference?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-600">
                        It starts with <span class="font-mono font-semibold text-navy-900">BT-</span> and is shown on the confirmation page after you book, and in the SMS or e-mail we send you.
                    </p>
                </div>
                <div class="rounded-3xl bg-navy-50/70 p-6 ring-1 ring-navy-100">
                    <h2 class="flex items-center gap-2 font-extrabold text-navy-900"><x-heroicon-o-lock-closed class="size-5 text-brand-600" /> Your privacy</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-600">Both the reference and the phone number you booked with are needed, so only you can see your booking.</p>
                </div>
                <div class="rounded-3xl bg-navy-900 p-6 text-white">
                    <h2 class="font-extrabold">Lost your reference?</h2>
                    <p class="mt-2 text-sm text-white/70">Call or message us with your name and pickup date and we'll find it for you.</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @if ($phone)
                            <a href="{{ tel_href($phone) }}" class="btn btn-sm bg-white text-navy-900 hover:bg-navy-50"><x-heroicon-o-phone class="size-4" /> Call</a>
                        @endif
                        @if ($wa)
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm">WhatsApp</a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.app>
