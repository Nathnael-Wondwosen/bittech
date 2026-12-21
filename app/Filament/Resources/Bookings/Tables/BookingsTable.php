<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingStatusActions;
use App\Filament\Resources\Bookings\BookingTools;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->weight('bold')
                    ->description(fn (Booking $record) => $record->customer_phone.' · '.$record->reference)
                    ->searchable(['customer_name', 'customer_phone', 'customer_email', 'reference']),
                TextColumn::make('vehicle.model')
                    ->label('Car')
                    ->formatStateUsing(fn (Booking $record) => $record->vehicle?->name)
                    ->description(fn (Booking $record) => trim($record->vehicle?->plate_number.($record->with_driver ? ' · with driver' : ''), ' ·'))
                    ->searchable(['make', 'model', 'plate_number']),
                TextColumn::make('pickup_date')
                    ->label('Dates')
                    ->formatStateUsing(fn (Booking $record) => $record->pickup_date->format('M j').' → '.$record->return_date->format('M j'))
                    ->description(fn (Booking $record) => new HtmlString(Blade::render(
                        '<x-filament::badge :color="$color">{{ $text }}</x-filament::badge>',
                        ['text' => $record->timing()[0], 'color' => $record->timing()[1]],
                    )))
                    ->sortable(),
                TextColumn::make('total')
                    ->money('ETB')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Requested')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('vehicle_id')
                    ->label('Vehicle')
                    ->relationship('vehicle', 'model')
                    ->searchable()
                    ->preload(),
                Filter::make('dates')
                    ->schema([
                        DatePicker::make('from')->label('Rental on or after'),
                        DatePicker::make('until')->label('Rental on or before'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('return_date', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('pickup_date', '<=', $d))),
            ])
            ->recordActions([
                ...array_map(fn (Action $step) => $step->button()->size('sm'), BookingStatusActions::steps()),
                BookingTools::call()->iconButton(),
                BookingTools::whatsapp()->iconButton(),
                ActionGroup::make([
                    ViewAction::make()->label('Open'),
                    BookingTools::reschedule(),
                    BookingTools::note(),
                    EditAction::make()->label('Edit customer details'),
                    BookingStatusActions::cancel(),
                ])->color('gray')->label('More'),
            ])
            ->emptyStateIcon('heroicon-o-check-circle')
            ->emptyStateHeading('Nothing here')
            ->emptyStateDescription('On the To do tab this means every request is answered and nothing is due.')
            ->recordUrl(fn (Booking $record) => route('filament.admin.resources.bookings.view', $record));
    }
}
