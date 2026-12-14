<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Filament\Support\DashboardPeriod;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Vehicle;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/** Key numbers for the selected period, each compared with the period before it. */
class RentalStatsOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 0;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        // Three per row on laptops, all six in one row on wide screens.
        return ['md' => 2, 'lg' => 3, '2xl' => 6];
    }

    protected function getStats(): array
    {
        $period = DashboardPeriod::fromFilters($this->pageFilters);

        // --- Revenue (booking value by pickup date) -----------------------------------------
        $revenueRows = Booking::query()
            ->whereIn('status', DashboardPeriod::EARNING)
            ->whereBetween('pickup_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->get(['pickup_date', 'total']);
        $revenue = (float) $revenueRows->sum('total');
        $revenueBefore = DashboardPeriod::revenueBetween($period->previousStart, $period->previousEnd);

        // --- Booking requests received ---------------------------------------------------------
        $requests = DashboardPeriod::bookingsBetween($period->start, $period->end)->get(['created_at', 'status']);
        $requestsBefore = DashboardPeriod::bookingsBetween($period->previousStart, $period->previousEnd)->count();
        $cancelled = $requests->where('status', BookingStatus::Cancelled)->count();

        // --- Fleet use today -----------------------------------------------------------------
        $fleet = Vehicle::published()->forRent()->count();
        $onRent = Vehicle::published()->forRent()->where('status', VehicleStatus::Rented)->count();
        $maintenance = Vehicle::published()->forRent()->where('status', VehicleStatus::Maintenance)->count();
        $utilisation = $fleet ? round($onRent / $fleet * 100) : 0;

        // --- Needs attention -----------------------------------------------------------------
        $pending = Booking::where('status', BookingStatus::Pending)->orderBy('created_at')->get(['created_at']);
        $unread = Message::unread()->count();
        $average = $revenueRows->count() ? $revenue / $revenueRows->count() : 0;

        return [
            $this->trend(
                Stat::make('Revenue', Number::abbreviate($revenue, maxPrecision: 1).' ETB'),
                DashboardPeriod::change($revenue, $revenueBefore),
            )
                ->icon(Heroicon::OutlinedBanknotes)
                ->extraAttributes(['data-tone' => 'success'])
                ->chart($period->buckets($revenueRows->map(fn ($b) => [$b->pickup_date, $b->total])))
                ->url(BookingResource::getUrl('index')),

            $this->trend(
                Stat::make('Booking requests', $requests->count()),
                DashboardPeriod::change($requests->count(), $requestsBefore),
            )
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->extraAttributes(['data-tone' => 'brand'])
                ->chart($period->buckets($requests->map(fn ($b) => [$b->created_at, 1])))
                ->url(BookingResource::getUrl('index')),

            Stat::make('Average booking', Number::format($average, maxPrecision: 0).' ETB')
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->extraAttributes(['data-tone' => 'violet'])
                ->description($cancelled ? "{$cancelled} cancelled in period" : 'No cancellations')
                ->descriptionIcon($cancelled ? Heroicon::OutlinedXCircle : Heroicon::OutlinedCheckCircle)
                ->color($cancelled ? 'warning' : 'success'),

            Stat::make('Fleet in use', $utilisation.'%')
                ->icon(Heroicon::OutlinedTruck)
                ->extraAttributes(['data-tone' => 'info'])
                ->description("{$onRent} on rent · ".($fleet - $onRent - $maintenance).' free'.($maintenance ? " · {$maintenance} in service" : ''))
                ->descriptionIcon(Heroicon::OutlinedKey)
                ->color($utilisation >= 70 ? 'success' : 'info')
                ->url(VehicleResource::getUrl('index')),

            Stat::make('Pending requests', $pending->count())
                ->icon(Heroicon::OutlinedClock)
                ->extraAttributes(['data-tone' => 'warning'])
                ->description($pending->isEmpty() ? 'All caught up' : 'Oldest waiting '.$pending->first()->created_at->diffForHumans(short: true, syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending->isEmpty() ? 'success' : 'warning')
                ->url(BookingResource::getUrl('index', ['tab' => 'pending'])),

            Stat::make('Unread messages', $unread)
                ->icon(Heroicon::OutlinedEnvelope)
                ->extraAttributes(['data-tone' => 'sky'])
                ->description($unread ? 'Reply soon' : 'Inbox clear')
                ->descriptionIcon(Heroicon::OutlinedInbox)
                ->color($unread ? 'danger' : 'gray')
                ->url(MessageResource::getUrl('index')),
        ];
    }

    private function trend(Stat $stat, ?float $change): Stat
    {
        if ($change === null) {
            return $stat->description('No data for previous period')->color('gray');
        }

        return $stat
            ->description(($change >= 0 ? '+' : '').$change.'% vs previous period')
            ->descriptionIcon($change >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->color($change >= 0 ? 'success' : 'danger');
    }
}
