<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageType: string implements HasColor, HasLabel
{
    case Contact = 'contact';
    case VehicleInquiry = 'vehicle_inquiry';
    case Corporate = 'corporate';

    public function getLabel(): string
    {
        return match ($this) {
            self::Contact => 'Contact',
            self::VehicleInquiry => 'Vehicle Inquiry',
            self::Corporate => 'Corporate Enquiry',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Contact => 'gray',
            self::VehicleInquiry => 'info',
            self::Corporate => 'warning',
        };
    }
}
