<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Support\DashboardPeriod;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** How the booking requests received in the period are split by status. */
class BookingStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Bookings by status';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    private const COLORS = [
        'pending' => '#f59e0b',
        'confirmed' => '#3b82f6',
        'active' => '#1f3567',
        'completed' => '#16a34a',
        'cancelled' => '#e31e24',
    ];

    public function getDescription(): ?string
    {
        return 'Requests received · '.DashboardPeriod::fromFilters($this->pageFilters)->label();
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $period = DashboardPeriod::fromFilters($this->pageFilters);
        $counts = DashboardPeriod::bookingsBetween($period->start, $period->end)
            ->get(['status'])
            ->countBy(fn ($b) => $b->status->value);

        $statuses = BookingStatus::cases();

        return [
            'datasets' => [[
                'data' => array_map(fn (BookingStatus $s) => $counts->get($s->value, 0), $statuses),
                'backgroundColor' => array_map(fn (BookingStatus $s) => self::COLORS[$s->value] ?? '#94a3b8', $statuses),
                'borderWidth' => 0,
            ]],
            'labels' => array_map(fn (BookingStatus $s) => $s->getLabel(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '68%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
