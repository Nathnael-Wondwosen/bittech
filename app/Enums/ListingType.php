<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ListingType: string implements HasLabel
{
    case Rent = 'rent';
    case Sale = 'sale';
    case Both = 'both';

    public function getLabel(): string
    {
        return match ($this) {
            self::Rent => 'For Rent',
            self::Sale => 'For Sale',
            self::Both => 'Rent & Sale',
        };
    }

    public function isForRent(): bool
    {
        return $this !== self::Sale;
    }

    public function isForSale(): bool
    {
        return $this !== self::Rent;
    }
}
