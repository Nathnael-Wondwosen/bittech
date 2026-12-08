<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Vehicle;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class RentalStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $pending = Booking::where('status', BookingStatus::Pending)->count();
        $onRent = Booking::where('status', BookingStatus::Active)->count();

        $fleet = Vehicle::published()->forRent()->count();
        $available = Vehicle::published()->forRent()->where('status', VehicleStatus::Available)->count();

        $unread = Message::unread()->count();

        $monthRevenue = (float) Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Active, BookingStatus::Completed])
            ->whereBetween('pickup_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        return [
            Stat::make('Pending requests', $pending)
                ->description($pending ? 'Waiting for your confirmation' : 'All caught up')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'pending'])),
            Stat::make('Cars on rent', $onRent)
                ->description("{$available} of {$fleet} available now")
                ->descriptionIcon(Heroicon::OutlinedKey)
                ->color('primary')
                ->url(VehicleResource::getUrl('index')),
            Stat::make('Bookings value this month', Number::format($monthRevenue).' ETB')
                ->description('Confirmed, on rent and completed')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Unread messages', $unread)
                ->description($unread ? 'Reply soon' : 'Inbox clear')
                ->descriptionIcon(Heroicon::OutlinedInbox)
                ->color($unread ? 'danger' : 'gray')
                ->url(MessageResource::getUrl('index')),
        ];
    }
}
