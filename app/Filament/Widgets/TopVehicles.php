<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Vehicles\VehicleResource;
use App\Filament\Support\DashboardPeriod;
use App\Models\Vehicle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** The vehicles that earned the most in the selected period. */
class TopVehicles extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    public function table(Table $table): Table
    {
        $period = DashboardPeriod::fromFilters($this->pageFilters);
        $earning = fn (Builder $q) => $q
            ->whereIn('status', DashboardPeriod::EARNING)
            ->whereBetween('pickup_date', [$period->start->toDateString(), $period->end->toDateString()]);

        return $table
            ->heading('Top vehicles')
            ->description('By booking value · '.$period->label())
            ->query(
                Vehicle::query()
                    ->forRent()
                    ->withSum(['bookings as revenue' => $earning], 'total')
                    ->withCount(['bookings as rentals' => $earning])
                    ->withSum(['bookings as days_rented' => $earning], 'days')
                    ->whereHas('bookings', $earning)
                    ->orderByDesc('revenue')
                    ->limit(5)
            )
            ->paginated(false)
            ->emptyStateHeading('No rentals in this period')
            ->emptyStateIcon('heroicon-o-truck')
            ->columns([
                TextColumn::make('name')
                    ->label('Vehicle')
                    ->state(fn (Vehicle $v) => $v->name)
                    ->description(fn (Vehicle $v) => $v->plate_number)
                    ->weight('bold'),
                TextColumn::make('rentals')->label('Rentals')->alignCenter(),
                TextColumn::make('days_rented')->label('Days')->alignCenter(),
                TextColumn::make('revenue')
                    ->label('Value')
                    ->formatStateUsing(fn ($state) => etb($state))
                    ->alignEnd()
                    ->color('success')
                    ->weight('bold'),
            ])
            ->recordUrl(fn (Vehicle $v) => VehicleResource::getUrl('edit', ['record' => $v]));
    }
}
