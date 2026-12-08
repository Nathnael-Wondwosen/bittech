<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Transmission: string implements HasLabel
{
    case Automatic = 'automatic';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
