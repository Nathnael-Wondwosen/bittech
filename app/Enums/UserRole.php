<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';   // full access, incl. users & settings
    case Staff = 'staff';   // vehicles, bookings, services, messages

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
