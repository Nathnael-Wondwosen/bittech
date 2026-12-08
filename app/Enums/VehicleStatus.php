<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VehicleStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Rented => 'Rented',
            self::Maintenance => 'In Maintenance',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Rented => 'warning',
            self::Maintenance => 'gray',
        };
    }

    /** Whether a customer may request this vehicle at all. */
    public function isBookable(): bool
    {
        return $this !== self::Maintenance;
    }
}
