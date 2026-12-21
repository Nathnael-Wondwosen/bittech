<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Actions\Bookings\CalculateRentalPrice;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;
use Throwable;

/**
 * Staff use this form to record phone / walk-in bookings.
 * Vehicle, dates and price are locked on this form; "Change dates or car" on the booking
 * re-checks availability and re-prices.
 */
class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Rental')
                    ->columns(2)
                    ->schema([
                        Select::make('vehicle_id')
                            ->label('Vehicle')
                            ->options(fn () => Vehicle::query()->published()->forRent()->orderBy('sort_order')->get()
                                ->mapWithKeys(fn (Vehicle $v) => [$v->id => "{$v->full_name} — ".Number::format((float) $v->daily_rate).' ETB/day']))
                            ->searchable()
                            ->required()
                            ->live()
                            ->disabledOn('edit')
                            ->columnSpanFull(),
                        DatePicker::make('pickup_date')
                            ->native(false)
                            ->displayFormat('M j, Y')
                            ->minDate(fn (string $operation) => $operation === 'create' ? today() : null)
                            ->required()
                            ->live()
                            ->disabledOn('edit'),
                        DatePicker::make('return_date')
                            ->native(false)
                            ->displayFormat('M j, Y')
                            ->afterOrEqual('pickup_date')
                            ->required()
                            ->live()
                            ->disabledOn('edit'),
                        Toggle::make('with_driver')
                            ->label('With driver')
                            ->live()
                            ->disabledOn('edit'),
                        TextInput::make('pickup_location')
                            ->maxLength(160)
                            ->placeholder('Office (default)'),
                        TextEntry::make('quote')
                            ->label('Price')
                            ->state(fn (Get $get) => self::quoteText($get))
                            ->visibleOn('create')
                            ->columnSpanFull(),
                    ]),
                Section::make('Customer')
                    ->columns(2)
                    ->schema([
                        Toggle::make('confirm_now')
                            ->label('Customer has agreed: confirm now')
                            ->helperText('Sends the confirmation by SMS (and e-mail if given).')
                            ->default(true)
                            ->visibleOn('create')
                            ->columnSpanFull(),
                        TextInput::make('customer_name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('customer_phone')
                            ->label('Phone')
                            ->tel()
                            ->required()
                            ->maxLength(30),
                        TextInput::make('customer_email')
                            ->label('Email')
                            ->email()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Customer notes')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Textarea::make('admin_notes')
                            ->label('Internal notes')
                            ->rows(3)
                            ->maxLength(3000)
                            ->hiddenOn('create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function quoteText(Get $get): string
    {
        $vehicle = $get('vehicle_id') ? Vehicle::find($get('vehicle_id')) : null;

        if (! $vehicle || ! $get('pickup_date') || ! $get('return_date')) {
            return 'Choose a vehicle and dates to see the price.';
        }

        try {
            $from = CarbonImmutable::parse($get('pickup_date'));
            $to = CarbonImmutable::parse($get('return_date'));
            $quote = app(CalculateRentalPrice::class)($vehicle, $from, $to, (bool) $get('with_driver'));
        } catch (Throwable $e) {
            return $e->getMessage();
        }

        $text = "{$quote->days} day(s) × ".Number::format($quote->dailyRate).' ETB';
        if ($quote->driverTotal > 0) {
            $text .= ' + driver '.Number::format($quote->driverTotal).' ETB';
        }
        $text .= ' = '.Number::format($quote->total).' ETB';

        if (! $vehicle->isAvailableBetween($from, $to)) {
            $text .= '  ⚠ Not available for these dates.';
        }

        return $text;
    }
}
