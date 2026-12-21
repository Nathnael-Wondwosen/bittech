<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Actions\Bookings\CreateBooking as CreateBookingAction;
use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Exceptions\VehicleUnavailableException;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Vehicle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected static bool $canCreateAnother = false;

    /** Route through the booking engine: availability lock + server-side pricing. */
    protected function handleRecordCreation(array $data): Model
    {
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        try {
            $booking = app(CreateBookingAction::class)($vehicle, $data, request()->ip());
        } catch (VehicleUnavailableException|InvalidArgumentException $e) {
            Notification::make()->danger()->title('Booking not created')->body($e->getMessage())->persistent()->send();
            $this->halt();
        }

        if ($data['confirm_now'] ?? false) {
            app(TransitionBooking::class)($booking, BookingStatus::Confirmed);
        }

        return $booking;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
