@php
    use Illuminate\Support\Number;

    $fmt = fn ($n) => $n === null ? null : Number::format((float) $n);
    $wa = whatsapp_url('Hello BitTech, I would like a price for renting a car.');

    // Worked example from a real vehicle, priced by the same code as the booking form.
    $example = $groups->flatten()->first(fn ($v) => $v->weekly_rate !== null) ?? $groups->flatten()->first();
    $quote = $example ? app(\App\Actions\Bookings\CalculateRentalPrice::class)($example, today(), today()->addDays(10)) : null;
@endphp

<x-layouts.app title="Rates & Pricing" description="Daily, weekly and monthly car rental prices in Addis Ababa for SUVs, sedans, pickups and minibuses, with or without a driver. All prices in ETB.">
    <x-page-hero
        eyebrow="Rates & pricing"
        title="Clear prices, no surprises"
        subtitle="All prices are in Ethiopian Birr per day. The longer you rent, the less you pay per day, and the discount is applied automatically when you book."
        :crumbs="['Car Rental' => route('vehicles.index'), 'Rates & Pricing' => null]"
    >
        @if ($lowestRate)
            <div class="mt-8 flex animate-fade-up flex-wrap gap-3 [animation-delay:180ms]">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/[0.08] px-4 py-2 text-sm ring-1 ring-white/20 backdrop-blur-sm">
                    <x-heroicon-o-key class="size-4 text-brand-400" /> Cars from <strong>{{ $fmt($lowestRate) }} ETB</strong> / day
                </span>
                @if ($lowestDriverRate)
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/[0.08] px-4 py-2 text-sm ring-1 ring-white/20 backdrop-blur-sm">
                        <x-heroicon-o-user class="size-4 text-brand-400" /> Driver from <strong>{{ $fmt($lowestDriverRate) }} ETB</strong> / day
                    </span>
                @endif
            </div>
        @endif
    </x-page-hero>

    {{-- ================================================================ HOW PRICING WORKS --}}
    <section class="pt-14 sm:pt-20">
        <div class="container-x">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ([
                    ['tag' => '1–6 days', 'title' => 'Daily rate', 'text' => 'The standard price per day for short rentals, airport runs and city trips.', 'icon' => 'heroicon-o-sun'],
                    ['tag' => '7+ days', 'title' => 'Weekly rate', 'text' => 'Rent for a week or more and a lower price per day applies to every day.', 'icon' => 'heroicon-o-calendar-days'],
                    ['tag' => '30+ days', 'title' => 'Monthly rate', 'text' => 'Our best price per day, ideal for projects, NGOs and long stays.', 'icon' => 'heroicon-o-calendar'],
                ] as $i => $tier)
                    <div class="relative overflow-hidden rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100" data-reveal style="--reveal-delay: {{ $i * 100 }}ms">
                        <div class="flex items-center justify-between">
                            <span class="flex size-11 items-center justify-center rounded-2xl bg-navy-800 text-white"><x-dynamic-component :component="$tier['icon']" class="size-5" /></span>
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700">{{ $tier['tag'] }}</span>
                        </div>
                        <h2 class="mt-5 text-lg font-extrabold text-navy-900">{{ $tier['title'] }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $tier['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================================================================ PRICE LIST --}}
    <section class="section">
        <div class="container-x space-y-14">
            @forelse ($groups as $category => $vehicles)
                <div data-reveal>
                    <div class="flex items-end justify-between gap-4">
                        <h2 class="text-2xl font-extrabold text-navy-900">{{ $category }}</h2>
                        <p class="text-sm text-ink-500">{{ $vehicles->count() }} {{ str('vehicle')->plural($vehicles->count()) }}</p>
                    </div>

                    {{-- Desktop table --}}
                    <div class="mt-5 hidden overflow-hidden rounded-3xl bg-white shadow-card ring-1 ring-navy-100 md:block">
                        <table class="w-full table-fixed text-left text-sm">
                            <thead class="bg-navy-50/70 text-xs font-bold tracking-wide text-navy-700 uppercase">
                                <tr>
                                    <th scope="col" class="w-[34%] px-6 py-4">Vehicle</th>
                                    <th scope="col" class="px-4 py-4 text-right">1–6 days</th>
                                    <th scope="col" class="px-4 py-4 text-right">7+ days</th>
                                    <th scope="col" class="px-4 py-4 text-right">30+ days</th>
                                    <th scope="col" class="px-4 py-4 text-right">Driver / day</th>
                                    <th scope="col" class="px-4 py-4 text-right">Deposit</th>
                                    <th scope="col" class="w-[10%] px-6 py-4"><span class="sr-only">Book</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy-100">
                                @foreach ($vehicles as $v)
                                    @php($thumb = $v->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY))
                                    <tr class="transition hover:bg-navy-50/40">
                                        <td class="px-6 py-4">
                                            <a href="{{ route('vehicles.show', $v) }}" wire:navigate.hover class="group flex items-center gap-4">
                                                <span class="block h-12 w-18 shrink-0 overflow-hidden rounded-xl bg-navy-50">
                                                    @if ($thumb)
                                                        <img style="{{ photo_preview($thumb->file_name) }}" src="{{ $thumb->getUrl('thumb') }}" alt="" width="72" height="48" loading="lazy" class="size-full object-cover">
                                                    @endif
                                                </span>
                                                <span>
                                                    <span class="block font-bold text-navy-900 group-hover:text-brand-600">{{ $v->make }} {{ $v->model }}</span>
                                                    <span class="block text-xs text-ink-500">{{ $v->year }} · {{ $v->seats }} seats · {{ $v->transmission?->getLabel() }}</span>
                                                </span>
                                            </a>
                                        </td>
                                        <td class="px-4 py-4 text-right font-extrabold whitespace-nowrap text-navy-900">{{ $fmt($v->daily_rate) }} <span class="text-xs font-medium text-ink-400">ETB</span></td>
                                        <td class="px-4 py-4 text-right whitespace-nowrap">{!! $v->weekly_rate !== null ? '<span class="font-bold text-emerald-700">'.e($fmt($v->weekly_rate)).'</span>' : '<span class="text-ink-300">—</span>' !!}</td>
                                        <td class="px-4 py-4 text-right whitespace-nowrap">{!! $v->monthly_rate !== null ? '<span class="font-bold text-emerald-700">'.e($fmt($v->monthly_rate)).'</span>' : '<span class="text-ink-300">—</span>' !!}</td>
                                        <td class="px-4 py-4 text-right whitespace-nowrap">
                                            @if ((float) $v->driver_daily_rate > 0)
                                                <span class="font-semibold text-navy-900">{{ $fmt($v->driver_daily_rate) }}</span>
                                                @if ($v->driver_required)<span class="block text-[11px] font-semibold text-brand-600">Driver included</span>@endif
                                            @elseif ($v->driver_required)
                                                <span class="text-xs font-semibold text-brand-600">Driver included</span>
                                            @else
                                                <span class="text-xs text-ink-400">Self-drive only</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-right whitespace-nowrap text-ink-600">{{ (float) $v->deposit_amount > 0 ? $fmt($v->deposit_amount) : '—' }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="{{ route('vehicles.show', $v) }}" wire:navigate.hover class="btn btn-primary btn-xs">Book</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile cards --}}
                    <div class="mt-5 grid gap-4 md:hidden">
                        @foreach ($vehicles as $v)
                            <a href="{{ route('vehicles.show', $v) }}" wire:navigate.hover class="block rounded-2xl bg-white p-5 shadow-card ring-1 ring-navy-100">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-navy-900">{{ $v->make }} {{ $v->model }}</p>
                                        <p class="text-xs text-ink-500">{{ $v->year }} · {{ $v->seats }} seats · {{ $v->transmission?->getLabel() }}</p>
                                    </div>
                                    <p class="text-right"><span class="text-lg font-extrabold text-navy-900">{{ $fmt($v->daily_rate) }}</span><span class="block text-[11px] text-ink-400">ETB / day</span></p>
                                </div>
                                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-navy-50/60 p-3 text-center text-xs">
                                    <div><dt class="text-ink-500">7+ days</dt><dd class="mt-0.5 font-bold text-emerald-700">{{ $fmt($v->weekly_rate) ?? '—' }}</dd></div>
                                    <div><dt class="text-ink-500">30+ days</dt><dd class="mt-0.5 font-bold text-emerald-700">{{ $fmt($v->monthly_rate) ?? '—' }}</dd></div>
                                    <div><dt class="text-ink-500">Driver</dt><dd class="mt-0.5 font-bold text-navy-900">{{ (float) $v->driver_daily_rate > 0 ? $fmt($v->driver_daily_rate) : ($v->driver_required ? 'Incl.' : '—') }}</dd></div>
                                </dl>
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-3xl bg-navy-50 p-10 text-center">
                    <p class="font-bold text-navy-900">Our price list is being updated.</p>
                    <p class="mt-1 text-sm text-ink-500">Please call or WhatsApp us for current rates.</p>
                </div>
            @endforelse

            <p class="text-xs text-ink-500">
                Prices per day in ETB. "—" means the daily rate applies. The price shown when you book is an estimate; the confirmed price is the one in our confirmation.
            </p>
        </div>
    </section>

    {{-- ================================================================ EXAMPLE + WHAT'S INCLUDED --}}
    <section class="section bg-navy-50/60">
        <div class="container-x grid grid-cols-1 gap-8 lg:grid-cols-2">
            @if ($quote)
                <div class="rounded-3xl bg-navy-900 p-8 text-white shadow-lift sm:p-10" data-reveal>
                    <p class="text-xs font-bold tracking-[0.25em] text-brand-400 uppercase">Example</p>
                    <h2 class="mt-3 text-2xl font-extrabold">10 days in a {{ $example->make }} {{ $example->model }}</h2>
                    <dl class="mt-8 space-y-3 text-sm">
                        <div class="flex justify-between gap-4 text-white/75">
                            <dt>{{ $quote->days }} days × {{ $fmt($quote->dailyRate) }} ETB {{ $quote->rateTier === 'daily' ? '' : '('.$quote->rateTier.' rate)' }}</dt>
                            <dd class="font-semibold whitespace-nowrap text-white">{{ $fmt($quote->rentalTotal) }} ETB</dd>
                        </div>
                        @if ($quote->rateTier !== 'daily')
                            <div class="flex justify-between gap-4 text-emerald-300">
                                <dt>You save compared to the daily rate</dt>
                                <dd class="font-semibold whitespace-nowrap">{{ $fmt(($quote->baseDailyRate - $quote->dailyRate) * $quote->days) }} ETB</dd>
                            </div>
                        @endif
                        @if ($quote->driverTotal > 0)
                            <div class="flex justify-between gap-4 text-white/75">
                                <dt>Driver, {{ $quote->days }} days</dt>
                                <dd class="font-semibold whitespace-nowrap text-white">{{ $fmt($quote->driverTotal) }} ETB</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 border-t border-white/15 pt-4 text-base">
                            <dt class="font-bold">Total</dt>
                            <dd class="text-2xl font-extrabold whitespace-nowrap">{{ $fmt($quote->total) }} ETB</dd>
                        </div>
                    </dl>
                    @if ($quote->depositAmount > 0)
                        <p class="mt-4 text-xs text-white/60">Plus a refundable deposit of {{ $fmt($quote->depositAmount) }} ETB.</p>
                    @endif
                    <a href="{{ route('vehicles.show', $example) }}" wire:navigate.hover class="btn btn-primary mt-8">Check your own dates <x-heroicon-m-arrow-right class="size-4" /></a>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2" data-reveal style="--reveal-delay: 120ms">
                <div class="rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100">
                    <h3 class="flex items-center gap-2 font-extrabold text-navy-900"><x-heroicon-s-check-circle class="size-5 text-emerald-600" /> Good to know</h3>
                    <ul class="mt-4 space-y-3 text-sm text-ink-600">
                        <li>No online payment: you pay at or before pickup.</li>
                        <li>The deposit is refunded when the car comes back in good condition.</li>
                        <li>Long-rental discounts are applied automatically.</li>
                        <li>Free cancellation before handover.</li>
                    </ul>
                </div>
                <div class="rounded-3xl bg-white p-7 shadow-card ring-1 ring-navy-100">
                    <h3 class="flex items-center gap-2 font-extrabold text-navy-900"><x-heroicon-s-information-circle class="size-5 text-navy-600" /> Not included</h3>
                    <ul class="mt-4 space-y-3 text-sm text-ink-600">
                        <li>Fuel: return the car with the same level as at pickup.</li>
                        <li>Traffic fines during the rental.</li>
                        <li>Trips outside Addis Ababa must be agreed in advance.</li>
                    </ul>
                    <a href="{{ route('terms') }}" wire:navigate.hover class="mt-5 inline-flex items-center gap-1 text-sm font-bold text-brand-600">Full rental terms <x-heroicon-m-arrow-right class="size-4" /></a>
                </div>
                <div class="rounded-3xl bg-brand-600 p-7 text-white shadow-glow sm:col-span-2">
                    <h3 class="text-lg font-extrabold">Need several cars or a long-term contract?</h3>
                    <p class="mt-1 text-sm text-white/85">We prepare tailored offers for companies, NGOs and projects.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('corporate') }}" wire:navigate.hover class="btn btn-sm bg-white text-brand-700 hover:bg-brand-50">Corporate rental</a>
                        @if ($wa)
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm bg-white/15 text-white ring-1 ring-white/40 hover:bg-white/25">Ask on WhatsApp</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
