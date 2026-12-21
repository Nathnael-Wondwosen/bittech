<?php

namespace App\Filament\Resources\Bookings;

use App\Actions\Bookings\CalculateRentalPrice;
use App\Actions\Bookings\RescheduleBooking;
use App\Enums\BookingStatus;
use App\Exceptions\VehicleUnavailableException;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Throwable;

/**
 * Everyday helpers for a booking, besides moving it to the next status:
 * contact the customer, change dates or car, and jot down a note.
 */
class BookingTools
{
    public static function call(): Action
    {
        return Action::make('call')
            ->label('Call')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->url(fn (Booking $record) => tel_href($record->customer_phone));
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Booking $record) => $record->whatsappUrl(), shouldOpenInNewTab: true);
    }

    public static function note(): Action
    {
        return Action::make('note')
            ->label('Add note')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->schema([
                Textarea::make('note')
                    ->label('Note (only staff can see it)')
                    ->placeholder('e.g. Called, will pick up at 3 pm')
                    ->rows(3)
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (Booking $record, array $data) {
                $record->addNote($data['note'].' ('.auth()->user()->name.')');
                $record->save();

                Notification::make()->success()->title('Note added')->send();
            });
    }

    public static function reschedule(): Action
    {
        $out = fn (Booking $record) => $record->status === BookingStatus::Active;

        return Action::make('reschedule')
            ->label(fn (Booking $record) => $out($record) ? 'Extend rental' : 'Change dates or car')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('gray')
            ->visible(fn (Booking $record) => in_array($record->status, BookingStatus::blocking(), true))
            ->modalDescription('The price is worked out again at current rates. The customer is not messaged, so please tell them.')
            ->modalSubmitActionLabel('Save changes')
            ->fillForm(fn (Booking $record) => [
                'vehicle_id' => $record->vehicle_id,
                'pickup_date' => $record->pickup_date->toDateString(),
                'return_date' => $record->return_date->toDateString(),
                'with_driver' => $record->with_driver,
            ])
            ->schema([
                Select::make('vehicle_id')
                    ->label('Vehicle')
                    ->options(fn (Booking $record) => Vehicle::withTrashed()
                        ->where(fn ($query) => $query
                            ->whereKey($record->vehicle_id)
                            ->orWhere(fn ($query) => $query->whereNull('deleted_at')->where('is_published', true)->whereIn('id', Vehicle::query()->forRent()->select('id'))))
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn (Vehicle $v) => [$v->id => $v->full_name]))
                    ->searchable()
                    ->required()
                    ->live()
                    ->disabled($out),
                DatePicker::make('pickup_date')->required()->live()->disabled($out),
                DatePicker::make('return_date')->required()->live()->afterOrEqual('pickup_date'),
                Toggle::make('with_driver')->label('With driver')->live()->disabled($out),
                TextEntry::make('new_price')
                    ->label('New price')
                    ->state(fn (Get $get, Booking $record) => self::preview($get, $record)),
            ])
            ->action(function (Booking $record, array $data, Action $action) {
                try {
                    app(RescheduleBooking::class)($record, $data);
                } catch (VehicleUnavailableException|InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Not changed')->body($e->getMessage())->persistent()->send();
                    $action->halt();
                }

                Notification::make()->success()->title("Booking {$record->reference} updated")->send();
            });
    }

    private static function preview(Get $get, Booking $record): string
    {
        $vehicle = Vehicle::withTrashed()->find($get('vehicle_id') ?: $record->vehicle_id);

        try {
            $quote = app(CalculateRentalPrice::class)(
                $vehicle,
                CarbonImmutable::parse($get('pickup_date') ?: $record->pickup_date),
                CarbonImmutable::parse($get('return_date') ?: $record->return_date),
                (bool) $get('with_driver'),
            );
        } catch (Throwable $e) {
            return $e->getMessage();
        }

        return number_format($quote->total).' ETB for '.$quote->days.' day(s), was '.number_format((float) $record->total).' ETB';
    }
}
