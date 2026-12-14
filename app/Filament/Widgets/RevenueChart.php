<?php

namespace App\Filament\Widgets;

use App\Filament\Support\AdminPalette;
use App\Filament\Support\DashboardPeriod;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Booking value per month: the last 12 months with the number of bookings, or this year against
 * last year. The dashed line is the same months one year earlier.
 */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Revenue';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    public ?string $filter = '12m';

    protected function getFilters(): ?array
    {
        return ['12m' => 'Last 12 months', 'year' => 'This year vs last year'];
    }

    public function getDescription(): ?string
    {
        [$months, $current, $previous] = $this->series();
        $total = array_sum($current);
        // Same months only: this year so far against the same months last year.
        $before = array_sum(array_filter($previous, fn ($v, $i) => $current[$i] !== null, ARRAY_FILTER_USE_BOTH));
        $change = DashboardPeriod::change($total, $before);

        return Number::format($total, maxPrecision: 0).' ETB'
            .($change === null ? '' : ' · '.($change >= 0 ? '+' : '').$change.'% on a year earlier')
            .' · confirmed, on-rent and completed bookings by pickup month';
    }

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array{0: Collection<int, CarbonImmutable>, 1: list<float>, 2: list<float>, 3: list<int>} */
    private function series(): array
    {
        return $this->cached[$this->filter] ??= $this->compute();
    }

    /** Per-request memo (not part of the Livewire state). */
    private array $cached = [];

    private function compute(): array
    {
        $first = $this->filter === 'year'
            ? CarbonImmutable::today()->startOfYear()
            : CarbonImmutable::today()->startOfMonth()->subMonths(11);
        $months = collect(range(0, 11))->map(fn (int $i) => $first->addMonths($i));

        $rows = Booking::query()
            ->whereIn('status', DashboardPeriod::EARNING)
            ->whereBetween('pickup_date', [$first->subYear()->toDateString(), $months->last()->endOfMonth()->toDateString()])
            ->get(['pickup_date', 'total'])
            ->groupBy(fn (Booking $b) => $b->pickup_date->format('Y-m'));

        $sum = fn (CarbonImmutable $m) => round((float) ($rows->get($m->format('Y-m'))?->sum('total') ?? 0));

        // Months still to come this year stay empty instead of dropping to zero.
        $future = fn (CarbonImmutable $m) => $m->isAfter(CarbonImmutable::today()->endOfMonth());

        return [
            $months,
            $months->map(fn ($m) => $future($m) ? null : $sum($m))->all(),
            $months->map(fn ($m) => $sum($m->subYear()))->all(),
            $months->map(fn ($m) => $future($m) ? null : ($rows->get($m->format('Y-m'))?->count() ?? 0))->all(),
        ];
    }

    protected function getData(): array
    {
        [$months, $current, $previous, $counts] = $this->series();
        $brand = AdminPalette::brand();
        $navy = AdminPalette::navy();
        $yoy = $this->filter === 'year';

        $datasets = [
            [
                'label' => $yoy ? (string) now()->year : 'Revenue (ETB)',
                'data' => $current,
                'borderColor' => $brand,
                'backgroundColor' => AdminPalette::alpha($brand, 0.12),
                'fill' => true,
                'tension' => 0.35,
                'pointRadius' => 3,
                'pointHoverRadius' => 5,
                'pointBackgroundColor' => $brand,
            ],
            [
                'label' => $yoy ? (string) (now()->year - 1) : 'A year earlier',
                'data' => $previous,
                'borderColor' => AdminPalette::alpha($navy[500], 0.7),
                'borderDash' => [5, 4],
                'borderWidth' => 1.5,
                'pointRadius' => 0,
                'tension' => 0.35,
                'fill' => false,
            ],
        ];

        if (! $yoy) {
            $datasets[] = [
                'type' => 'bar',
                'label' => 'Bookings',
                'data' => $counts,
                'backgroundColor' => AdminPalette::alpha($navy[800], 0.18),
                'borderRadius' => 4,
                'yAxisID' => 'count',
                'order' => 2,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $months->map(fn ($m) => $m->format($yoy ? 'M' : 'M y'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        $scales = ['y' => ['beginAtZero' => true, 'position' => 'left']];

        if ($this->filter !== 'year') {
            $scales['count'] = ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'ticks' => ['precision' => 0]];
        }

        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => $scales,
        ];
    }
}
