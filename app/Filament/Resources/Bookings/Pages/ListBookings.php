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
        $count = fn (BookingStatus $s) => Booking::where('status', $s)->count();

        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make('Pending')
                ->badge($count(BookingStatus::Pending) ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Pending)),
            'upcoming' => Tab::make('Confirmed')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Confirmed)->reorder('pickup_date')),
            'active' => Tab::make('On rent')
                ->badge($count(BookingStatus::Active) ?: null)
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Active)->reorder('return_date')),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Completed)),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Cancelled)),
        ];
    }
}
