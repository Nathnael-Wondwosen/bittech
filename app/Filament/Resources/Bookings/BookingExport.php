<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Export CSV" on the bookings list: bookings by pickup date and status, ready for Excel / accounting.
 * Streams the file, so it works for any number of rows without using much memory.
 */
class BookingExport
{
    public const COLUMNS = [
        'Reference', 'Status', 'Booked on', 'Pickup', 'Return', 'Days', 'Vehicle', 'Plate',
        'Customer', 'Phone', 'E-mail', 'With driver', 'Pickup location', 'Daily rate', 'Driver fee / day', 'Deposit', 'Total (ETB)',
    ];

    public static function action(): Action
    {
        return Action::make('export')
            ->label('Export CSV')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->modalHeading('Export bookings')
            ->modalDescription('Download a spreadsheet of bookings (opens in Excel or Google Sheets).')
            ->modalSubmitActionLabel('Download')
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('from')->label('Pickup from')->default(now()->startOfMonth())->required(),
                    DatePicker::make('until')->label('Pickup until')->default(now()->endOfMonth())->afterOrEqual('from')->required(),
                ]),
                CheckboxList::make('statuses')
                    ->label('Statuses')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()]))
                    ->default([BookingStatus::Confirmed->value, BookingStatus::Active->value, BookingStatus::Completed->value])
                    ->columns(3)
                    ->required(),
            ])
            ->action(fn (array $data) => static::download(
                CarbonImmutable::parse($data['from']),
                CarbonImmutable::parse($data['until']),
                $data['statuses'],
            ));
    }

    /** @param list<string> $statuses */
    public static function download(CarbonImmutable $from, CarbonImmutable $until, array $statuses): StreamedResponse
    {
        $filename = 'bittech-bookings-'.$from->format('Ymd').'-'.$until->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($from, $until, $statuses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Amharic names correctly
            fputcsv($out, self::COLUMNS);

            Booking::query()
                ->with('vehicle:id,make,model,year,plate_number')
                ->whereIn('status', $statuses)
                ->whereBetween('pickup_date', [$from->toDateString(), $until->toDateString()])
                // lazy(), not lazyById(): lazyById pages on "id > last id", which skips rows
                // as soon as the order is anything other than id (here: pickup date).
                ->orderBy('pickup_date')
                ->orderBy('id')
                ->lazy(500)
                ->each(fn (Booking $b) => fputcsv($out, self::row($b)));

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<string|int|float|null> */
    public static function row(Booking $b): array
    {
        return array_map(self::safe(...), [
            $b->reference,
            $b->status->getLabel(),
            $b->created_at?->format('Y-m-d H:i'),
            $b->pickup_date->format('Y-m-d'),
            $b->return_date->format('Y-m-d'),
            $b->days,
            $b->vehicle?->name,
            $b->vehicle?->plate_number,
            $b->customer_name,
            $b->customer_phone,
            $b->customer_email,
            $b->with_driver ? 'Yes' : 'No',
            $b->pickup_location,
            $b->daily_rate,
            $b->driver_daily_rate,
            $b->deposit_amount,
            $b->total,
        ]);
    }

    /** Neutralise spreadsheet formulas in customer-typed text (CSV injection). */
    private static function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
