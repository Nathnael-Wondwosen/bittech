<?php

namespace App\Filament\Resources\Vehicles;

use App\Models\Vehicle;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Notifications\Notification;

/**
 * Delete buttons for vehicles, shared by the table and the edit page.
 *
 * The rules live on the Vehicle model (it refuses the delete itself); these actions only explain
 * to staff why a vehicle was kept:
 *  - Delete (to trash): not while it has bookings that still need it.
 *  - Delete permanently: only a vehicle that was never booked, because booking history points at it.
 */
class VehicleDeleteActions
{
    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->before(function (Vehicle $record, DeleteAction $action) {
                if ($record->hasOpenBookings()) {
                    self::explain('Vehicle has open bookings', self::openBookingsMessage($record));
                    $action->cancel();
                }
            });
    }

    public static function forceDelete(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (Vehicle $record, ForceDeleteAction $action) {
                if (! $record->canBeForceDeleted()) {
                    self::explain('Vehicle has booking history', 'It stays in the trash so past bookings and reports keep their vehicle. It is already hidden from the website.');
                    $action->cancel();
                }
            });
    }

    public static function deleteBulk(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount) => "{$failureCount} vehicle(s) were kept because they still have pending, confirmed or on-rent bookings. Cancel or complete those bookings first.");
    }

    public static function forceDeleteBulk(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount) => "{$failureCount} vehicle(s) were kept in the trash because they have booking history.");
    }

    private static function openBookingsMessage(Vehicle $vehicle): string
    {
        $references = $vehicle->openBookings()->orderBy('pickup_date')->limit(3)->pluck('reference');
        $more = $vehicle->openBookings()->count() - $references->count();

        return 'Cancel or complete these bookings first: '.$references->implode(', ')
            .($more > 0 ? " and {$more} more" : '').'. To take it off the website now, use "Hide from website" instead.';
    }

    private static function explain(string $title, string $body): void
    {
        Notification::make()->danger()->title($title)->body($body)->persistent()->send();
    }
}
