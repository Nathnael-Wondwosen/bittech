<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingExport;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BookingExport::action(),
            CreateAction::make()->label('New booking'),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (Builder $query) => $query->count() ?: null;

        return [
            'todo' => Tab::make('To do')
                ->icon('heroicon-o-bolt')
                ->badge($count(Booking::query()->needsAction()))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->needsAction()->reorder('pickup_date')),
            'pending' => Tab::make('New requests')
                ->badge($count(Booking::query()->pending()))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Pending)),
            'upcoming' => Tab::make('Confirmed')
                ->badge($count(Booking::query()->where('status', BookingStatus::Confirmed)))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Confirmed)->reorder('pickup_date')),
            'active' => Tab::make('On rent')
                ->badge($count(Booking::query()->where('status', BookingStatus::Active)))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Active)->reorder('return_date')),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Completed)),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Cancelled)),
            'all' => Tab::make('All'),
        ];
    }
}
