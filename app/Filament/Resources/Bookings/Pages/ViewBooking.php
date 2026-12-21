<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\BookingStatusActions;
use App\Filament\Resources\Bookings\BookingTools;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Booking '.$this->getRecord()->reference;
    }

    protected function getHeaderActions(): array
    {
        return [
            ...BookingStatusActions::steps(),
            BookingTools::call(),
            BookingTools::whatsapp(),
            ActionGroup::make([
                BookingTools::reschedule(),
                BookingTools::note(),
                EditAction::make()->label('Edit customer details')->color('gray'),
                BookingStatusActions::cancel(),
            ])->label('More')->button()->color('gray'),
        ];
    }
}
