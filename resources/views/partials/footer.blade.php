@php
    $services = \Illuminate\Support\Facades\Cache::remember('footer.services', 3600, fn () => \App\Models\Service::active()->get(['id', 'title', 'slug']));
    $social = array_filter((array) setting('social', []));
@endphp

<footer class="relative overflow-hidden bg-ink-950 text-ink-300">
    <div class="pointer-events-none absolute inset-0 bg-grid-light mask-fade-b"></div>
    <div class="pointer-events-none absolute -top-40 left-1/2 h-80 w-[60rem] -translate-x-1/2 rounded-full bg-brand-600/20 blur-3xl"></div>

    <div class="container-x relative pt-16 pb-10 lg:pt-20">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <x-logo dark />
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-ink-300">
                    {{ str(setting('about'))->limit(170) }}
                </p>
                <p class="mt-5 text-xs text-ink-400">
                    Reg. No. <span class="font-semibold text-ink-200">{{ setting('registration_no') }}</span>
                </p>
                @if ($social)
                    <div class="mt-6 flex gap-2">
                        @foreach ($social as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               class="flex size-10 items-center justify-center rounded-xl bg-white/5 text-sm font-bold text-ink-200 capitalize ring-1 ring-white/10 transition hover:bg-white/10 hover:text-white"
                               aria-label="{{ ucfirst($network) }}">{{ substr($network, 0, 2) }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid gap-10 sm:grid-cols-3 lg:col-span-8">
                <div>
                    <h3 class="text-sm font-bold text-white">Explore</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li><a href="{{ route('vehicles.index') }}" wire:navigate class="transition hover:text-white">Rent a car</a></li>
                        <li><a href="{{ route('vehicles.index', ['listing' => 'sale']) }}" wire:navigate class="transition hover:text-white">Vehicles for sale</a></li>
                        <li><a href="{{ route('services') }}" wire:navigate class="transition hover:text-white">Our services</a></li>
                        <li><a href="{{ route('home') }}#about" wire:navigate class="transition hover:text-white">About us</a></li>
                        <li><a href="{{ route('contact') }}" wire:navigate class="transition hover:text-white">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Services</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($services as $service)
                            <li><a href="{{ route('services') }}#{{ $service->slug }}" wire:navigate class="transition hover:text-white">{{ $service->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Get in touch</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex gap-2.5">
                            <x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-brand-400" />
                            <span>{{ setting('address') }}</span>
                        </li>
                        <li class="flex gap-2.5">
                            <x-heroicon-o-phone class="mt-0.5 size-4 shrink-0 text-brand-400" />
                            <a href="{{ tel_href(setting('phone')) }}" class="transition hover:text-white">{{ setting('phone') }}</a>
                        </li>
                        <li class="flex gap-2.5">
                            <x-heroicon-o-envelope class="mt-0.5 size-4 shrink-0 text-brand-400" />
                            <a href="mailto:{{ setting('email') }}" class="break-all transition hover:text-white">{{ setting('email') }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-14 flex flex-col gap-3 border-t border-white/10 pt-8 text-xs text-ink-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ setting('company_name') }}. All rights reserved.</p>
            <nav aria-label="Legal" class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('terms') }}" wire:navigate class="transition hover:text-white">Rental terms</a>
                <a href="{{ route('privacy') }}" wire:navigate class="transition hover:text-white">Privacy policy</a>
                <span>Addis Ababa, Ethiopia</span>
            </nav>
        </div>
    </div>
</footer>
