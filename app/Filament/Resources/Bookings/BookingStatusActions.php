<?php

namespace App\Filament\Resources\Bookings;

use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * Workflow buttons shared by the bookings table and the booking view page.
 */
class BookingStatusActions
{
    /** @return array<Action> */
    public static function make(): array
    {
        return [...self::steps(), self::cancel()];
    }

    /** The normal way forward. At most one of these applies to a booking. */
    public static function steps(): array
    {
        return [
            self::transition('confirm', 'Confirm', BookingStatus::Confirmed, Heroicon::OutlinedCheck, 'info',
                'Confirm this booking? The customer is sent a confirmation by SMS (and e-mail if they gave one).'),
            self::transition('start', 'Hand over car', BookingStatus::Active, Heroicon::OutlinedKey, 'primary',
                'Mark the car as picked up? The vehicle will be shown as Rented.'),
            self::transition('complete', 'Mark returned', BookingStatus::Completed, Heroicon::OutlinedCheckBadge, 'success',
                'Mark the car as returned and the booking as completed?'),
        ];
    }

    public static function cancel(): Action
    {
        return self::transition('cancel', 'Cancel booking', BookingStatus::Cancelled, Heroicon::OutlinedXCircle, 'danger',
                'Cancel this booking? The dates become available again and the customer is notified. The reason stays internal.', withReason: true);
    }

    private static function transition(
        string $name,
        string $label,
        BookingStatus $to,
        Heroicon $icon,
        string $color,
        string $confirmation,
        bool $withReason = false,
    ): Action {
        $action = Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (Booking $record) => $record->status->canTransitionTo($to))
            ->requiresConfirmation()
            ->modalDescription($confirmation)
            ->action(function (Booking $record, array $data) use ($to) {
                try {
                    app(TransitionBooking::class)($record, $to, $data['reason'] ?? null);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title("Booking {$record->reference} is now {$to->getLabel()}")
                    ->send();
            });

        if ($withReason) {
            $action->schema([
                Textarea::make('reason')
                    ->label('Reason (internal)')
                    ->rows(2)
                    ->maxLength(500),
            ]);
        }

        return $action;
    }
}
