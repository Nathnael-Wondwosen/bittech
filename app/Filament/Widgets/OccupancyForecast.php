<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Support\AdminPalette;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

/**
 * How busy the fleet will be: cars booked per day for the coming weeks (confirmed and on rent,
 * plus pending requests on top) and the share of the rental fleet that is taken.
 */
class OccupancyForecast extends ChartWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Fleet occupancy forecast';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    public ?string $filter = '14';

    protected function getFilters(): ?array
    {
        return ['14' => 'Next 14 days', '30' => 'Next 30 days'];
    }

    public function getDescription(): ?string
    {
        $data = $this->forecast();
        $peak = collect($data['booked'])->max();

        return $data['fleet']
            ? "Average {$data['average']}% booked · busiest day {$peak} of {$data['fleet']} cars"
            : 'Add rental vehicles to see the forecast';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array{days: list<CarbonImmutable>, booked: list<int>, pending: list<int>, percent: list<int>, fleet: int, average: int} */
    private function forecast(): array
    {
        return $this->cached[$this->filter] ??= $this->compute();
    }

    /** Per-request memo (not part of the Livewire state). */
    private array $cached = [];

    private function compute(): array
    {
        $count = (int) ($this->filter === '30' ? 30 : 14);
        $from = CarbonImmutable::today();
        $to = $from->addDays($count - 1);
        $fleet = Vehicle::published()->forRent()->count();

        $bookings = Booking::query()
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('pickup_date', '<=', $to)
            ->whereDate('return_date', '>=', $from)
            ->get(['status', 'pickup_date', 'return_date']);

        $days = [];
        $booked = [];
        $pending = [];
        foreach (range(0, $count - 1) as $i) {
            $day = $from->addDays($i);
            $on = $bookings->filter(fn (Booking $b) => $b->pickup_date->lte($day) && $b->return_date->gte($day));
            $days[] = $day;
            $pending[] = $on->where('status', BookingStatus::Pending)->count();
            $booked[] = $on->count() - end($pending);
        }

        $percent = array_map(fn ($n) => $fleet ? (int) min(100, round($n / $fleet * 100)) : 0, $booked);

        return [
            'days' => $days,
            'booked' => $booked,
            'pending' => $pending,
            'percent' => $percent,
            'fleet' => $fleet,
            'average' => $percent ? (int) round(array_sum($percent) / count($percent)) : 0,
        ];
    }

    protected function getData(): array
    {
        $data = $this->forecast();
        $navy = AdminPalette::navy();

        return [
            'datasets' => [
                [
                    'type' => 'line',
                    'label' => '% of fleet booked',
                    'data' => $data['percent'],
                    'borderColor' => AdminPalette::brand(),
                    'backgroundColor' => AdminPalette::brand(),
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 4,
                    'tension' => 0.35,
                    'yAxisID' => 'percent',
                    'order' => 0,
                ],
                [
                    'label' => 'Confirmed & on rent',
                    'data' => $data['booked'],
                    'backgroundColor' => $navy[800],
                    'borderRadius' => 4,
                    'stack' => 'cars',
                    'order' => 1,
                ],
                [
                    'label' => 'Pending requests',
                    'data' => $data['pending'],
                    'backgroundColor' => AdminPalette::alpha(AdminPalette::AMBER, 0.75),
                    'borderRadius' => 4,
                    'stack' => 'cars',
                    'order' => 1,
                ],
            ],
            'labels' => array_map(
                fn (CarbonImmutable $d) => $d->isToday() ? 'Today' : $d->format(count($data['days']) > 14 ? 'j M' : 'D j'),
                $data['days'],
            ),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => [
                'x' => ['stacked' => true, 'grid' => ['display' => false]],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Cars']],
                'percent' => [
                    'position' => 'right', 'min' => 0, 'max' => 100,
                    'grid' => ['drawOnChartArea' => false],
                    'ticks' => ['stepSize' => 25],
                    'title' => ['display' => true, 'text' => '%'],
                ],
            ],
        ];
    }
}
