<?php

namespace App\Filament\Resources\Vehicles\Pages;

use App\Filament\Resources\Vehicles\VehicleDeleteActions;
use App\Filament\Resources\Vehicles\VehicleResource;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VehicleDeleteActions::delete(),
            VehicleDeleteActions::forceDelete(),
            RestoreAction::make(),
        ];
    }
}
