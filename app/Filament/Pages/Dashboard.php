<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Filament\Support\DashboardPeriod;
use App\Filament\Widgets;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Home of the admin: greeting, quick actions, a reporting period filter and the business widgets.
 */
class Dashboard extends BaseDashboard
{
    // Filters without a form: the reporting period is picked from a button in the header row.
    use HasFiltersAction;

    public function getTitle(): string|Htmlable
    {
        return 'Dashboard';
    }

    public function getHeading(): string|Htmlable
    {
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return $greeting.', '.str(auth()->user()?->name)->before(' ');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return now()->format('l, F j, Y').' · Here is how BitTech Car Rental is doing.';
    }

    /** Switch the reporting period; widgets update and the choice is remembered for this session. */
    public function setPeriod(int $days): void
    {
        $this->filters = [...($this->filters ?? []), 'period' => DashboardPeriod::fromFilters(['period' => $days])->days];
        $this->updatedFilters();
    }

    /** "Last 30 days ▾": the reporting period, first in the header row. */
    private function periodAction(): ActionGroup
    {
        // Closures, because header actions are built before a click changes the period and rendered after it.
        $current = fn (): int => DashboardPeriod::fromFilters($this->filters)->days;

        return ActionGroup::make(array_map(
            fn (int $days, string $label) => Action::make("period{$days}")
                ->label($label)
                ->icon(fn () => $days === $current() ? Heroicon::Check : Heroicon::OutlinedCalendar)
                ->color(fn () => $days === $current() ? 'primary' : 'gray')
                ->action(fn () => $this->setPeriod($days)),
            array_keys(DashboardPeriod::OPTIONS),
            DashboardPeriod::OPTIONS,
        ))
            ->label(fn () => DashboardPeriod::OPTIONS[$current()])
            ->tooltip('Reporting period for the figures below')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('gray')
            ->button()
            ->dropdownPlacement('bottom-start');
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->periodAction(),
            Action::make('newBooking')
                ->label('New booking')
                ->icon(Heroicon::OutlinedPlus)
                ->url(BookingResource::getUrl('create')),
            Action::make('addVehicle')
                ->label('Add vehicle')
                ->icon(Heroicon::OutlinedTruck)
                ->color('gray')
                ->url(VehicleResource::getUrl('create')),
            Action::make('calendar')
                ->label('Fleet calendar')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(FleetCalendar::getUrl()),
            Action::make('website')
                ->label('View website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('home'), shouldOpenInNewTab: true),
        ];
    }

    public function getWidgets(): array
    {
        return [
            // The period's key numbers, then today, then detail in rows of a wide (2) and a narrow (1) card.
            Widgets\RentalStatsOverview::class,
            Widgets\TodayBoard::class,
            Widgets\LaunchChecklist::class,
            Widgets\RevenueChart::class,
            Widgets\BookingStatusChart::class,
            Widgets\OccupancyForecast::class,
            Widgets\FleetStatusChart::class,
            Widgets\UpcomingMovements::class,
            Widgets\LatestMessages::class,
            Widgets\TopVehicles::class,
            Widgets\RevenueByCategory::class,
            Widgets\RecentActivity::class,
        ];
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 3];
    }
}
