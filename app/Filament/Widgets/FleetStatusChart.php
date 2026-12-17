<?php

namespace App\Filament\Widgets;

use App\Enums\VehicleStatus;
use App\Filament\Support\AdminPalette;
use App\Models\Vehicle;
use Filament\Widgets\ChartWidget;

/** Rental fleet right now: available, on rent, in maintenance. */
class FleetStatusChart extends ChartWidget
{
    protected static ?int $sort = 7;

    protected ?string $heading = 'Fleet right now';

    protected ?string $description = 'Published rental vehicles';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '220px';

    protected ?string $pollingInterval = '60s';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Vehicle::published()->forRent()->get(['status'])->countBy(fn ($v) => $v->status->value);
        $statuses = VehicleStatus::cases();
        $colors = ['available' => AdminPalette::GREEN, 'rented' => AdminPalette::navy()[800], 'maintenance' => AdminPalette::AMBER];

        return [
            'datasets' => [[
                'data' => array_map(fn (VehicleStatus $s) => $counts->get($s->value, 0), $statuses),
                'backgroundColor' => array_map(fn (VehicleStatus $s) => $colors[$s->value] ?? '#94a3b8', $statuses),
                'borderWidth' => 0,
                'hoverOffset' => 6,
            ]],
            'labels' => array_map(fn (VehicleStatus $s) => $s->getLabel(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '66%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
