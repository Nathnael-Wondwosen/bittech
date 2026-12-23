@php
    /** @var \App\Models\Booking $booking */
    $v = $booking->vehicle;
    $media = $v?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    $fmt = fn ($n) => \Illuminate\Support\Number::format((float) $n);
@endphp

<x-layouts.app title="Booking request received" noindex>
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-emerald-50/70 via-white to-white"></div>
        <div class="pointer-events-none absolute inset-0 bg-grid mask-fade-b opacity-50"></div>

        <div class="container-x relative max-w-3xl pt-12 pb-20 sm:pt-16 sm:pb-28">
            <div class="text-center">
                <div class="mx-auto flex size-20 animate-fade-up items-center justify-center rounded-full bg-emerald-500 text-white shadow-[0_10px_30px_-10px_rgb(16_185_129/0.6)] ring-8 ring-emerald-100">
                    <x-heroicon-m-check class="size-10" />
                </div>
                <h1 class="mt-8 animate-fade-up text-3xl font-extrabold tracking-tight text-ink-950 [animation-delay:80ms] sm:text-4xl">
                    Thank you, {{ str($booking->customer_name)->before(' ') }}!
                </h1>
                <p class="mx-auto mt-4 max-w-xl animate-fade-up text-lg text-ink-600 [animation-delay:140ms]">
                    Your booking request has been received. Our team will call you on
                    <span class="font-semibold text-ink-900">{{ $booking->customer_phone }}</span> shortly to confirm.
                </p>
            </div>

            <div class="mt-10 card animate-fade-up overflow-hidden [animation-delay:200ms]">
                <div class="flex flex-col items-center justify-between gap-2 bg-navy-800 px-6 py-5 text-white sm:flex-row">
                    <p class="text-sm text-ink-300">Booking reference</p>
                    <p class="font-mono text-2xl font-extrabold tracking-wider">{{ $booking->reference }}</p>
                </div>

                <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-[180px_1fr] sm:p-8">
                    <div class="overflow-hidden rounded-2xl bg-gradient-to-br from-white to-navy-50">
                        @if ($media)
                            <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('thumb') }}" width="480" height="320" alt="{{ $v->full_name }}" class="aspect-[3/2] w-full object-cover">
                        @else
                            <div class="flex aspect-[3/2] items-center justify-center p-4"><x-vehicle-illustration :category="$v?->category" /></div>
                        @endif
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div class="col-span-2">
                            <dt class="text-ink-500">Vehicle</dt>
                            <dd class="text-lg font-bold text-ink-950">{{ $v?->full_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Pickup</dt>
                            <dd class="font-semibold text-ink-900">{{ $booking->pickup_date->format('D, M j, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Return</dt>
                            <dd class="font-semibold text-ink-900">{{ $booking->return_date->format('D, M j, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Duration</dt>
                            <dd class="font-semibold text-ink-900">{{ $booking->days }} {{ str('day')->plural($booking->days) }}{{ $booking->with_driver ? ' · with driver' : '' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Estimated total</dt>
                            <dd class="text-lg font-extrabold text-ink-950">{{ $fmt($booking->total) }} ETB</dd>
                        </div>
                    </dl>
                </div>
                @if ((float) $booking->deposit_amount > 0)
                    <p class="border-t border-ink-100 px-6 py-4 text-sm text-ink-500 sm:px-8">
                        A refundable security deposit of <span class="font-semibold text-ink-800">{{ $fmt($booking->deposit_amount) }} ETB</span> applies.
                    </p>
                @endif
            </div>

            <div class="mt-8 grid grid-cols-1 animate-fade-up gap-4 [animation-delay:260ms] sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'heroicon-o-phone-arrow-down-left', 'title' => 'We call you', 'text' => 'Usually within business hours.'],
                    ['icon' => 'heroicon-o-identification', 'title' => 'Bring documents', 'text' => 'ID or passport and driving licence.'],
                    ['icon' => 'heroicon-o-key', 'title' => 'Pick up & drive', 'text' => 'Collect the car on your pickup date.'],
                ] as $step)
                    <div class="rounded-2xl bg-ink-50 p-5">
                        <x-dynamic-component :component="$step['icon']" class="size-6 text-brand-600" />
                        <p class="mt-3 font-bold text-ink-950">{{ $step['title'] }}</p>
                        <p class="mt-1 text-sm text-ink-600">{{ $step['text'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                @if ($wa = whatsapp_url('Hello Bittech, my booking reference is '.$booking->reference.'.'))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg">WhatsApp us</a>
                @endif
                <a href="{{ tel_href(setting('phone')) }}" class="btn btn-light btn-lg"><x-heroicon-o-phone class="size-5" /> {{ setting('phone') }}</a>
                <a href="{{ route('booking.lookup', ['ref' => $booking->reference]) }}" wire:navigate.hover class="btn btn-ghost btn-lg">Check status later</a>
            </div>
        </div>
    </section>
</x-layouts.app>
