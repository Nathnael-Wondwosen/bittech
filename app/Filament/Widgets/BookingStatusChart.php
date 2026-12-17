<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Support\AdminPalette;
use App\Filament\Support\DashboardPeriod;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** How the booking requests received in the period are split by status. */
class BookingStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 5;

    protected ?string $heading = 'Bookings by status';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '240px';

    /** @return array<string, string> status => colour */
    private function colors(): array
    {
        return [
            'pending' => AdminPalette::AMBER,
            'confirmed' => AdminPalette::BLUE,
            'active' => AdminPalette::navy()[800],
            'completed' => AdminPalette::GREEN,
            'cancelled' => AdminPalette::brand(),
        ];
    }

    /** Requests received in the period, counted by status. */
    private function counts(): \Illuminate\Support\Collection
    {
        $period = DashboardPeriod::fromFilters($this->pageFilters);

        return $this->cached ??= DashboardPeriod::bookingsBetween($period->start, $period->end)
            ->get(['status'])
            ->countBy(fn ($b) => $b->status->value);
    }

    private ?\Illuminate\Support\Collection $cached = null;

    public function getDescription(): ?string
    {
        $counts = $this->counts();
        $total = $counts->sum();
        $label = DashboardPeriod::fromFilters($this->pageFilters)->label();

        if (! $total) {
            return "No requests · {$label}";
        }

        // Of the requests already answered, how many were accepted.
        $accepted = $counts->only(['confirmed', 'active', 'completed'])->sum();
        $answered = $accepted + $counts->get('cancelled', 0);
        $rate = $answered ? round($accepted / $answered * 100) : null;

        return $total.' '.str('request')->plural($total)
            .($rate === null ? '' : " · {$rate}% accepted")
            ." · {$label}";
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = $this->counts();
        $colors = $this->colors();

        $statuses = BookingStatus::cases();

        return [
            'datasets' => [[
                'data' => array_map(fn (BookingStatus $s) => $counts->get($s->value, 0), $statuses),
                'backgroundColor' => array_map(fn (BookingStatus $s) => $colors[$s->value] ?? AdminPalette::SLATE, $statuses),
                'borderWidth' => 0,
                'hoverOffset' => 6,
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
