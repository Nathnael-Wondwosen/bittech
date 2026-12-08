<?php

namespace App\Exceptions;

use App\Models\Vehicle;
use Carbon\CarbonInterface;
use RuntimeException;

class VehicleUnavailableException extends RuntimeException
{
    public function __construct(
        public readonly Vehicle $vehicle,
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
    ) {
        parent::__construct(sprintf(
            'Sorry, the %s is not available from %s to %s. Please choose other dates or another vehicle.',
            $vehicle->name,
            $from->format('M j, Y'),
            $to->format('M j, Y'),
        ));
    }
}
