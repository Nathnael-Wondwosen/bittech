<?php

namespace App\Filament\Widgets;

use App\Filament\Support\AdminPalette;
use App\Filament\Support\DashboardPeriod;
use App\Models\Booking;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/** Which kinds of vehicle (SUV, sedan, pickup...) bring in the money in the selected period. */
class RevenueByCategory extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 11;

    protected ?string $heading = 'Revenue by vehicle type';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public function getDescription(): ?string
    {
        $rows = $this->rows();
        $period = DashboardPeriod::fromFilters($this->pageFilters)->label();

        if ($rows->isEmpty()) {
            return "No confirmed bookings · {$period}";
        }

        $share = round($rows->first()['revenue'] / max(1, $rows->sum('revenue')) * 100);

        return "{$rows->first()['name']} leads with {$share}% · {$period}";
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /** @return Collection<int, array{name: string, revenue: float, rentals: int}> highest first */
    private function rows(): Collection
    {
        $period = DashboardPeriod::fromFilters($this->pageFilters);

        return Booking::query()
            ->with('vehicle.category:id,name')
            ->whereIn('status', DashboardPeriod::EARNING)
            ->whereBetween('pickup_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->get(['id', 'vehicle_id', 'total'])
            ->groupBy(fn (Booking $b) => $b->vehicle?->category?->name ?? 'Other')
            ->map(fn (Collection $group, string $name) => [
                'name' => $name,
                'revenue' => (float) $group->sum('total'),
                'rentals' => $group->count(),
            ])
            ->sortByDesc('revenue')
            ->values();
    }

    protected function getData(): array
    {
        $rows = $this->rows();

        return [
            'datasets' => [[
                'label' => 'Revenue (ETB)',
                'data' => $rows->map(fn ($r) => round($r['revenue']))->all(),
                'backgroundColor' => AdminPalette::series($rows->count()),
                'borderWidth' => 0,
                'hoverOffset' => 6,
            ]],
            'labels' => $rows->map(fn ($r) => $r['name'].' · '.Number::abbreviate($r['revenue'], maxPrecision: 1))->all(),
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
