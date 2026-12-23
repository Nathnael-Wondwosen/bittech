@php
    $services = \Illuminate\Support\Facades\Cache::remember('footer.services', 3600, fn () => \App\Models\Service::active()->get(['id', 'title', 'slug', 'icon']));
    $social = array_filter((array) setting('social', []));
    $lat = setting('map_latitude');
    $lng = setting('map_longitude');
    $mapUrl = $lat && $lng ? "https://www.google.com/maps/search/?api=1&query={$lat},{$lng}" : null;
@endphp

<footer class="bg-navy-950 text-navy-200">
    <div class="container-x pt-14 pb-24 lg:pt-20 lg:pb-10">
        <div class="grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-12">
            <div class="col-span-2 lg:col-span-4">
                <x-logo />
                <p class="mt-5 max-w-sm text-sm leading-relaxed">
                    {{ mb_strlen($about = (string) setting('about')) > 170 ? str($about)->limit(170, '', preserveWords: true)->rtrim(' .,;:—-')->append('…') : $about }}
                </p>
                <p class="mt-4 text-xs text-navy-300">
                    Reg. No. <span class="font-semibold text-white">{{ setting('registration_no') }}</span>
                </p>
                @if ($social)
                    <div class="mt-6 flex gap-2">
                        @foreach ($social as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               class="flex size-9 items-center justify-center rounded-full bg-white/10 text-[11px] font-bold text-white uppercase transition hover:bg-brand-600"
                               aria-label="{{ ucfirst($network) }}">{{ substr($network, 0, 2) }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-bold text-white">Navigation</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('about') }}" wire:navigate.hover class="transition hover:text-white">About Us</a></li>
                    <li><a href="{{ route('services') }}" wire:navigate.hover class="transition hover:text-white">Our Services</a></li>
                    <li><a href="{{ route('contact') }}" wire:navigate.hover class="transition hover:text-white">Contact Us</a></li>
                    <li><a href="{{ route('vehicles.index') }}" wire:navigate.hover class="transition hover:text-white">Car Rental</a></li>
                    <li><a href="{{ route('rates') }}" wire:navigate.hover class="transition hover:text-white">Rates &amp; Pricing</a></li>
                    <li><a href="{{ route('how-to-rent') }}" wire:navigate.hover class="transition hover:text-white">How to Rent</a></li>
                    <li><a href="{{ route('chauffeur') }}" wire:navigate.hover class="transition hover:text-white">Chauffeur &amp; Airport</a></li>
                    <li><a href="{{ route('corporate') }}" wire:navigate.hover class="transition hover:text-white">Corporate Rental</a></li>
                    <li><a href="{{ route('vehicles.index', ['listing' => 'sale']) }}" wire:navigate.hover class="transition hover:text-white">Cars for Sale</a></li>
                    <li><a href="{{ route('booking.lookup') }}" wire:navigate.hover class="transition hover:text-white">Check My Booking</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3">
                <h3 class="text-sm font-bold text-white">Our services</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach ($services as $service)
                        <li><a href="{{ route('services.show', $service) }}" wire:navigate.hover class="transition hover:text-white">{{ $service->title }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="col-span-2 rounded-2xl bg-white/[0.04] p-5 ring-1 ring-white/10 lg:col-span-3 lg:rounded-none lg:bg-transparent lg:p-0 lg:ring-0">
                <h3 class="text-sm font-bold text-white">Contact</h3>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-2.5">
                        <x-heroicon-o-phone class="mt-0.5 size-4 shrink-0 text-brand-400" />
                        <a href="{{ tel_href(setting('phone')) }}" class="transition hover:text-white">{{ setting('phone') }}</a>
                    </li>
                    <li class="flex gap-2.5">
                        <x-heroicon-o-envelope class="mt-0.5 size-4 shrink-0 text-brand-400" />
                        <a href="mailto:{{ setting('email') }}" class="break-all transition hover:text-white">{{ setting('email') }}</a>
                    </li>
                    <li class="flex gap-2.5">
                        <x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-brand-400" />
                        <span>{{ setting('address') }}</span>
                    </li>
                </ul>
                @if ($mapUrl)
                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="btn btn-xs mt-5 bg-white text-navy-900 hover:bg-brand-600 hover:text-white">
                        <x-heroicon-m-map-pin class="size-3.5" /> View location
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-14 flex flex-col gap-3 border-t border-white/10 pt-8 text-xs text-navy-300 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ rtrim((string) setting('company_name'), '.') }}. All rights reserved.</p>
            <nav aria-label="Legal" class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('terms') }}" wire:navigate.hover class="transition hover:text-white">Rental terms</a>
                <a href="{{ route('privacy') }}" wire:navigate.hover class="transition hover:text-white">Privacy policy</a>
                <a href="{{ route('photo-credits') }}" wire:navigate.hover class="transition hover:text-white">Photo credits</a>
                <span>Addis Ababa, Ethiopia</span>
            </nav>
        </div>
    </div>
</footer>
