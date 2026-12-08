<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardPeriod;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

/** Booking value and number of bookings per month for the last 12 months. */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Revenue, last 12 months';

    protected ?string $description = 'Confirmed, on-rent and completed bookings, by pickup month (ETB)';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $months = collect(range(11, 0))->map(fn (int $ago) => CarbonImmutable::today()->startOfMonth()->subMonths($ago));

        $rows = Booking::query()
            ->whereIn('status', DashboardPeriod::EARNING)
            ->where('pickup_date', '>=', $months->first()->toDateString())
            ->get(['pickup_date', 'total'])
            ->groupBy(fn (Booking $b) => $b->pickup_date->format('Y-m'));

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (ETB)',
                    'data' => $months->map(fn ($m) => round((float) ($rows->get($m->format('Y-m'))?->sum('total') ?? 0)))->all(),
                    'borderColor' => '#e31e24',
                    'backgroundColor' => 'rgba(227, 30, 36, 0.10)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 3,
                    'pointBackgroundColor' => '#e31e24',
                ],
                [
                    'label' => 'Bookings',
                    'data' => $months->map(fn ($m) => $rows->get($m->format('Y-m'))?->count() ?? 0)->all(),
                    'borderColor' => '#1f3567',
                    'backgroundColor' => '#1f3567',
                    'tension' => 0.35,
                    'pointRadius' => 3,
                    'yAxisID' => 'count',
                ],
            ],
            'labels' => $months->map(fn ($m) => $m->format('M y'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left'],
                'count' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
