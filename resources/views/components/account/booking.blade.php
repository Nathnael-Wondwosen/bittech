@props(['booking'])
@php
    use App\Enums\BookingStatus;
    $v = $booking->vehicle;
    $media = $v?->getFirstMedia(\App\Models\Vehicle::MEDIA_GALLERY);
    [$chip, $message] = match ($booking->status) {
        BookingStatus::Pending => ['bg-amber-50 text-amber-800 ring-amber-200', 'We will call or SMS you to confirm.'],
        BookingStatus::Confirmed => ['bg-sky-50 text-sky-800 ring-sky-200', 'Confirmed. Bring your ID or passport and driving licence at pickup.'],
        BookingStatus::Active => ['bg-brand-50 text-brand-700 ring-brand-200', 'The vehicle is with you. Call us if you need help.'],
        BookingStatus::Completed => ['bg-emerald-50 text-emerald-800 ring-emerald-200', 'Completed. Thank you for renting with us.'],
        BookingStatus::Cancelled => ['bg-red-50 text-red-700 ring-red-200', 'This booking was cancelled.'],
    };
@endphp
<article class="card grid gap-5 p-5 sm:grid-cols-[180px_1fr] sm:p-6">
    <div class="overflow-hidden rounded-2xl bg-navy-50">
        @if ($media)
            <img style="{{ photo_preview($media->file_name) }}" src="{{ $media->getUrl('thumb') }}" alt="{{ $v->full_name }}" width="480" height="320" loading="lazy" class="aspect-[3/2] w-full object-cover">
        @else
            <div class="flex aspect-[3/2] items-center justify-center p-4"><x-vehicle-illustration :category="$v?->category" /></div>
        @endif
    </div>
    <div>
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-extrabold text-navy-900">{{ $v?->full_name ?? 'Vehicle' }}</h3>
                <p class="font-mono text-xs text-ink-500">{{ $booking->reference }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $chip }}">{{ $booking->status->getLabel() }}</span>
        </div>
        <p class="mt-3 text-sm font-semibold text-ink-900">
            {{ $booking->pickup_date->format('D, M j') }} → {{ $booking->return_date->format('D, M j, Y') }}
            <span class="font-normal text-ink-500">· {{ $booking->days }} {{ str('day')->plural($booking->days) }}{{ $booking->with_driver ? ' · with driver' : '' }}</span>
        </p>
        <p class="mt-1 text-sm text-ink-600">{{ $booking->status === BookingStatus::Pending ? 'Estimated total' : 'Total' }}: <span class="font-bold text-ink-950">{{ etb($booking->total) }}</span></p>
        <p class="mt-2 text-sm text-ink-500">{{ $message }}</p>
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($booking->status->canTransitionTo(BookingStatus::Cancelled))
                <form method="post" action="{{ route('account.bookings.cancel', $booking) }}" x-data @submit="confirm('Cancel booking {{ $booking->reference }}?') || $event.preventDefault()">
                    @csrf
                    <button class="btn btn-outline btn-sm">Cancel booking</button>
                </form>
            @endif
            @if ($v && $v->is_published && ! $v->trashed() && in_array($booking->status, [BookingStatus::Completed, BookingStatus::Cancelled], true))
                <a href="{{ route('vehicles.show', $v) }}" class="btn btn-primary btn-sm">Book this car again</a>
            @endif
        </div>
    </div>
</article>
