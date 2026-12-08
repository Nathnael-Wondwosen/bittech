<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Cars going out (confirmed pickups) and coming back (returns) in the next 3 days. */
class UpcomingMovements extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $heading = 'Pickups and returns, next 3 days';

    public function table(Table $table): Table
    {
        $today = today();
        $until = today()->addDays(3);

        return $table
            ->query(
                Booking::query()
                    ->with('vehicle')
                    ->where(fn (Builder $q) => $q
                        ->where(fn (Builder $q) => $q->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])
                            ->whereBetween('pickup_date', [$today, $until]))
                        ->orWhere(fn (Builder $q) => $q->where('status', BookingStatus::Active)
                            ->where('return_date', '<=', $until)))
            )
            ->defaultSort('pickup_date')
            ->paginated([5, 10])
            ->emptyStateHeading('Nothing scheduled')
            ->emptyStateDescription('No pickups or returns in the next 3 days.')
            ->columns([
                TextColumn::make('movement')
                    ->label('')
                    ->badge()
                    ->state(fn (Booking $r) => $r->status === BookingStatus::Active ? 'Return' : 'Pickup')
                    ->color(fn (string $state) => $state === 'Return' ? 'success' : 'info'),
                TextColumn::make('when')
                    ->label('Date')
                    ->state(fn (Booking $r) => ($r->status === BookingStatus::Active ? $r->return_date : $r->pickup_date))
                    ->date('D, M j')
                    ->color(fn (Booking $r) => $r->status === BookingStatus::Active && $r->return_date->isPast() ? 'danger' : null),
                TextColumn::make('vehicle.model')
                    ->label('Vehicle')
                    ->formatStateUsing(fn (Booking $r) => $r->vehicle?->name),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Booking $r) => $r->customer_phone),
                TextColumn::make('status')->badge(),
                TextColumn::make('reference'),
            ])
            ->recordUrl(fn (Booking $r) => BookingResource::getUrl('view', ['record' => $r]));
    }
}
