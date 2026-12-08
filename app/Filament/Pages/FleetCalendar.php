<?php

namespace App\Filament\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\Vehicle;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Timeline of the rental fleet: one row per vehicle, one column per day, bookings drawn as bars.
 * Shows at a glance which car is free when, and makes double-checking dates on the phone easy.
 */
class FleetCalendar extends Page
{
    protected string $view = 'filament.pages.fleet-calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Rentals';

    protected static ?string $navigationLabel = 'Fleet calendar';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Fleet calendar';

    /** First day shown (Y-m-d). */
    #[Url]
    public string $start = '';

    #[Url]
    public int $days = 14;

    public function mount(): void
    {
        $this->start = $this->parseStart($this->start)->toDateString();
        $this->days = in_array($this->days, [7, 14, 30], true) ? $this->days : 14;
    }

    public function previous(): void
    {
        $this->start = $this->parseStart($this->start)->subDays($this->days)->toDateString();
    }

    public function next(): void
    {
        $this->start = $this->parseStart($this->start)->addDays($this->days)->toDateString();
    }

    public function today(): void
    {
        $this->start = CarbonImmutable::today()->subDay()->toDateString();
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [7, 14, 30], true) ? $days : 14;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newBooking')
                ->label('New booking')
                ->icon(Heroicon::OutlinedPlus)
                ->url(BookingResource::getUrl('create')),
        ];
    }

    protected function getViewData(): array
    {
        $start = $this->parseStart($this->start);
        $end = $start->addDays($this->days - 1);

        $dates = collect(range(0, $this->days - 1))->map(fn (int $i) => $start->addDays($i));

        $vehicles = Vehicle::query()
            ->forRent()
            ->with(['category', 'bookings' => fn ($q) => $q
                ->where('status', '!=', BookingStatus::Cancelled)
                ->where('pickup_date', '<=', $end->toDateString())
                ->where('return_date', '>=', $start->toDateString())
                ->orderBy('pickup_date'),
            ])
            ->orderBy('sort_order')
            ->orderBy('make')
            ->get();

        $rows = $vehicles->map(fn (Vehicle $vehicle) => [
            'vehicle' => $vehicle,
            'bars' => $vehicle->bookings->map(function (Booking $b) use ($start, $end) {
                $from = CarbonImmutable::parse($b->pickup_date)->max($start);
                $to = CarbonImmutable::parse($b->return_date)->min($end);

                return [
                    'booking' => $b,
                    'col' => (int) $start->diffInDays($from) + 2,          // +2: column 1 is the vehicle name
                    'span' => (int) $from->diffInDays($to) + 1,
                    'clippedStart' => $b->pickup_date->lt($start),
                    'clippedEnd' => $b->return_date->gt($end),
                    'url' => BookingResource::getUrl('view', ['record' => $b]),
                ];
            }),
        ]);

        $bookedDays = $rows->sum(fn ($r) => $r['bars']->where('booking.status', '!=', BookingStatus::Pending)->sum('span'));
        $capacity = max(1, $vehicles->count() * $this->days);

        return [
            'dates' => $dates,
            'rows' => $rows,
            'rangeLabel' => $start->format('M j').' – '.$end->format('M j, Y'),
            'occupancy' => round($bookedDays / $capacity * 100),
        ];
    }

    private function parseStart(string $value): CarbonImmutable
    {
        try {
            return $value !== '' ? CarbonImmutable::parse($value)->startOfDay() : CarbonImmutable::today()->subDay();
        } catch (\Throwable) {
            return CarbonImmutable::today()->subDay();
        }
    }
}
