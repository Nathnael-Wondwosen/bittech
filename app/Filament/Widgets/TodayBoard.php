<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Filament\Pages\FleetCalendar;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Filament\Support\AdminPalette;
use App\Models\Booking;
use App\Models\Vehicle;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The day at a glance: cars going out and coming back, anything late, what is free to rent,
 * and requests waiting for an answer. Refreshes every minute.
 */
class TodayBoard extends Widget
{
    protected static ?int $sort = 1;

    protected string $view = 'filament.widgets.today-board';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected function getViewData(): array
    {
        $today = today();

        $pickups = Booking::query()->with('vehicle')
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])
            ->whereDate('pickup_date', $today)
            ->get();

        $returns = Booking::query()->with('vehicle')
            ->where('status', BookingStatus::Active)
            ->whereDate('return_date', $today)
            ->get();

        // Late: on rent past the return date, or confirmed but never picked up.
        $overdue = Booking::query()->with('vehicle')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->where('status', BookingStatus::Active)->whereDate('return_date', '<', $today))
                ->orWhere(fn (Builder $q) => $q->where('status', BookingStatus::Confirmed)->whereDate('pickup_date', '<', $today)))
            ->get();

        $fleet = Vehicle::published()->forRent()->count();
        $free = Vehicle::published()->forRent()
            ->where('status', VehicleStatus::Available)
            ->availableBetween($today, $today)
            ->count();

        $pending = Booking::pending()->count();

        $schedule = $this->schedule($overdue, $pickups, $returns);

        return [
            'navy' => AdminPalette::navy(),
            'brand' => AdminPalette::brand(),
            'summary' => $this->summary($pickups->count(), $returns->count(), $overdue->count(), $pending),
            'tiles' => [
                [
                    'label' => 'Going out today',
                    'value' => $pickups->count(),
                    'hint' => $pickups->where('status', BookingStatus::Pending)->count() ? $pickups->where('status', BookingStatus::Pending)->count().' not confirmed yet' : 'Pickups',
                    'icon' => 'heroicon-o-arrow-up-right',
                    'url' => BookingResource::getUrl('index'),
                    'tone' => 'sky',
                ],
                [
                    'label' => 'Coming back today',
                    'value' => $returns->count(),
                    'hint' => 'Returns',
                    'icon' => 'heroicon-o-arrow-down-left',
                    'url' => BookingResource::getUrl('index'),
                    'tone' => 'emerald',
                ],
                [
                    'label' => 'Overdue',
                    'value' => $overdue->count(),
                    'hint' => $overdue->isEmpty() ? 'Nothing late' : 'Needs a call',
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'url' => BookingResource::getUrl('index'),
                    'tone' => $overdue->isEmpty() ? 'white' : 'red',
                ],
                [
                    'label' => 'Free to rent now',
                    'value' => $free,
                    'hint' => "of {$fleet} rental cars",
                    'icon' => 'heroicon-o-key',
                    'url' => VehicleResource::getUrl('index'),
                    'tone' => 'white',
                    'meter' => $fleet ? round($free / $fleet * 100) : 0,
                ],
                [
                    'label' => 'Waiting for an answer',
                    'value' => $pending,
                    'hint' => $pending ? 'Confirm or decline' : 'All answered',
                    'icon' => 'heroicon-o-inbox-arrow-down',
                    'url' => BookingResource::getUrl('index', ['tab' => 'pending']),
                    'tone' => $pending ? 'amber' : 'white',
                ],
            ],
            'schedule' => $schedule->take(6),
            'more' => max(0, $schedule->count() - 6),
            'calendarUrl' => FleetCalendar::getUrl(),
        ];
    }

    /** Late first, then pickups, then returns. */
    private function schedule(Collection $overdue, Collection $pickups, Collection $returns): Collection
    {
        $row = fn (Booking $b, string $kind) => [
            'kind' => $kind,
            'booking' => $b,
            'url' => BookingResource::getUrl('view', ['record' => $b]),
            'detail' => match ($kind) {
                'late-return' => ($late = (int) $b->return_date->diffInDays(today(), true)).' '.str('day')->plural($late).' late · was due '.$b->return_date->format('M j'),
                'late-pickup' => 'Was due '.$b->pickup_date->format('D, M j'),
                'pickup' => $b->status === BookingStatus::Pending ? 'Pickup · not confirmed' : 'Pickup'.($b->with_driver ? ' · with driver' : ''),
                default => 'Return · '.$b->days.' '.str('day')->plural($b->days),
            },
        ];

        return collect()
            ->merge($overdue->map(fn ($b) => $row($b, $b->status === BookingStatus::Active ? 'late-return' : 'late-pickup')))
            ->merge($pickups->map(fn ($b) => $row($b, 'pickup')))
            ->merge($returns->map(fn ($b) => $row($b, 'return')));
    }

    private function summary(int $out, int $back, int $late, int $pending): string
    {
        $parts = [];
        $parts[] = match ($out) { 0 => 'No cars going out', 1 => '1 car going out', default => "{$out} cars going out" };
        $parts[] = match ($back) { 0 => 'none coming back', 1 => '1 coming back', default => "{$back} coming back" };
        $sentence = implode(', ', $parts).' today.';

        if ($late) {
            $sentence .= ' '.($late === 1 ? '1 booking is late' : "{$late} bookings are late").'.';
        }
        if ($pending) {
            $sentence .= ' '.($pending === 1 ? '1 request is' : "{$pending} requests are").' waiting for you.';
        }

        return $sentence;
    }
}
