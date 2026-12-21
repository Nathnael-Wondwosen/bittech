<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Booking;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('status')->badge(),
                        TextEntry::make('timing')
                            ->label('When')
                            ->badge()
                            ->state(fn (Booking $record) => $record->timing()[0])
                            ->color(fn (Booking $record) => $record->timing()[1]),
                        TextEntry::make('next_step')
                            ->label('What to do now')
                            ->weight('bold')
                            ->state(fn (Booking $record) => $record->nextStep()),
                    ]),
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Rental')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('vehicle.full_name')
                                ->label('Vehicle')
                                ->weight('bold')
                                ->columnSpan(2),
                            TextEntry::make('vehicle.plate_number')
                                ->label('Plate')
                                ->placeholder('—'),
                            TextEntry::make('pickup_date')->date('D, M j, Y'),
                            TextEntry::make('return_date')->date('D, M j, Y'),
                            TextEntry::make('days')->suffix(' day(s)'),
                            IconEntry::make('with_driver')->boolean(),
                            TextEntry::make('pickup_location')->placeholder('Office'),
                        ]),
                    Section::make('Customer')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('customer_name')->label('Name'),
                            TextEntry::make('customer_phone')
                                ->label('Phone')
                                ->url(fn (Booking $record) => 'tel:'.preg_replace('/[^0-9+]/', '', $record->customer_phone))
                                ->copyable(),
                            TextEntry::make('customer_email')
                                ->label('Email')
                                ->placeholder('—')
                                ->copyable(),
                            TextEntry::make('notes')
                                ->label('Customer notes')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ]),
                    Section::make('Internal notes')
                        ->schema([
                            TextEntry::make('admin_notes')
                                ->hiddenLabel()
                                ->placeholder('No notes yet.')
                                ->prose(),
                        ])
                        ->collapsible(),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('History')
                        ->schema([
                            TextEntry::make('reference')->copyable()->weight('bold'),
                            TextEntry::make('created_at')->label('Requested')->dateTime('M j, Y H:i'),
                            TextEntry::make('confirmed_at')->dateTime('M j, Y H:i')->visible(fn (Booking $r) => $r->confirmed_at),
                            TextEntry::make('completed_at')->dateTime('M j, Y H:i')->visible(fn (Booking $r) => $r->completed_at),
                            TextEntry::make('cancelled_at')->dateTime('M j, Y H:i')->visible(fn (Booking $r) => $r->cancelled_at),
                        ]),
                    Section::make('Price (ETB)')
                        ->schema([
                            TextEntry::make('daily_rate')->label('Rate / day')->money('ETB'),
                            TextEntry::make('rental_total')->label('Rental')->money('ETB'),
                            TextEntry::make('driver_total')->label('Driver')->money('ETB')
                                ->visible(fn (Booking $r) => $r->with_driver),
                            TextEntry::make('total')->money('ETB')->weight('bold')->size('lg'),
                            TextEntry::make('deposit_amount')->label('Refundable deposit')->money('ETB'),
                        ]),
                ]),
            ]);
    }
}
