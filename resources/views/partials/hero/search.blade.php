{{--
    Availability search used inside the hero layouts.
    $variant: "glass" (over photos) or "light" (on white).
--}}
@php
    $glass = ($variant ?? 'glass') === 'glass';
    $field = $glass ? 'rounded-2xl px-3 py-2.5 transition hover:bg-white/10 min-[380px]:px-4' : 'rounded-2xl px-3 py-2.5 transition hover:bg-navy-50 min-[380px]:px-4';
    $label = $glass ? 'block text-[11px] font-bold tracking-wider text-white/70 uppercase' : 'block text-[11px] font-bold tracking-wider text-ink-500 uppercase';
    $input = $glass
        ? 'mt-0.5 w-full border-0 bg-transparent p-0 text-base font-semibold text-white focus:ring-0 focus:outline-none'
        : 'mt-0.5 w-full border-0 bg-transparent p-0 text-base font-semibold text-navy-900 focus:ring-0 focus:outline-none';
    // Light calendar icon on the glass version. Dates only: on the dropdown it would make the list dark too.
    $date = $glass ? '[color-scheme:dark]' : '';
    $divider = $glass ? 'lg:border-l lg:border-white/15' : 'lg:border-l lg:border-navy-100';
@endphp

<form action="{{ route('vehicles.index') }}" method="get" data-trip-dates aria-label="Find available cars"
      @class([
          'grid grid-cols-2 gap-1 p-2 text-left lg:grid-cols-[1fr_1fr_1fr_auto]',
          // Phones get a deeper tint instead of the frosted blur, which would be redrawn every frame over the zooming photo.
          'rounded-3xl bg-white/10 ring-1 ring-white/20 backdrop-blur-xl shadow-[0_30px_60px_-20px_rgb(0_0_0/0.5)] max-md:bg-navy-950/65 max-md:backdrop-blur-none' => $glass,
          'rounded-3xl bg-white ring-1 ring-navy-100 shadow-lift' => ! $glass,
      ])>
    <div class="{{ $field }}">
        <label for="h-from" class="{{ $label }}">Pickup</label>
        <input id="h-from" name="from" type="date" min="{{ today()->toDateString() }}" value="{{ today()->addDay()->toDateString() }}" class="{{ $input }} {{ $date }}">
    </div>
    <div class="{{ $field }} {{ $divider }} border-l {{ $glass ? 'border-white/15' : 'border-navy-100' }}">
        <label for="h-to" class="{{ $label }}">Return</label>
        <input id="h-to" name="to" type="date" min="{{ today()->addDay()->toDateString() }}" value="{{ today()->addDays(4)->toDateString() }}" class="{{ $input }} {{ $date }}">
    </div>
    <div class="{{ $field }} {{ $divider }} col-span-2 lg:col-span-1 border-t lg:border-t-0 {{ $glass ? 'border-white/10' : 'border-navy-100' }}">
        <label for="h-cat" class="{{ $label }}">Vehicle type</label>
        <select id="h-cat" name="category" class="search-select {{ $input }}">
            <option value="">Any type</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-lg col-span-2 lg:col-span-1">
        <x-heroicon-o-magnifying-glass class="size-5" /> Search
    </button>
</form>
