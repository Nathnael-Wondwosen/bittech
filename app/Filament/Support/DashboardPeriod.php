<?php

namespace App\Filament\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The reporting window chosen with the dashboard's period filter, plus the window before it
 * (for "% vs previous period") and small helpers shared by the dashboard widgets.
 */
final class DashboardPeriod
{
    public const OPTIONS = [
        7 => 'Last 7 days',
        30 => 'Last 30 days',
        90 => 'Last 90 days',
        365 => 'Last 12 months',
    ];

    /** Bookings that represent real business (not pending, not cancelled). */
    public const EARNING = [BookingStatus::Confirmed, BookingStatus::Active, BookingStatus::Completed];

    public function __construct(
        public readonly int $days,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly CarbonImmutable $previousStart,
        public readonly CarbonImmutable $previousEnd,
    ) {}

    /** @param array<string, mixed>|null $filters The dashboard page filters. */
    public static function fromFilters(?array $filters): self
    {
        $days = (int) ($filters['period'] ?? 30);
        $days = array_key_exists($days, self::OPTIONS) ? $days : 30;

        $end = CarbonImmutable::today()->endOfDay();
        $start = CarbonImmutable::today()->subDays($days - 1)->startOfDay();

        return new self(
            $days,
            $start,
            $end,
            $start->subDays($days),
            $start->subSecond(),
        );
    }

    public function label(): string
    {
        return self::OPTIONS[$this->days];
    }

    /** Booking value counted by pickup date, as on the old dashboard. */
    public static function revenueBetween(CarbonImmutable $from, CarbonImmutable $to): float
    {
        return (float) Booking::query()
            ->whereIn('status', self::EARNING)
            ->whereBetween('pickup_date', [$from->toDateString(), $to->toDateString()])
            ->sum('total');
    }

    public static function bookingsBetween(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Booking::query()->whereBetween('created_at', [$from, $to]);
    }

    /** Percentage change, or null when there is nothing to compare with. */
    public static function change(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    /**
     * Splits the period into (at most) 12 equal buckets and sums a value per bucket: the sparkline data.
     *
     * @param  iterable<array{0: \DateTimeInterface|string, 1: float|int}>  $points  [date, value] pairs
     * @return list<float>
     */
    public function buckets(iterable $points): array
    {
        $count = min(12, $this->days);
        $size = $this->days / $count;
        $series = array_fill(0, $count, 0.0);

        foreach ($points as [$date, $value]) {
            $offset = CarbonImmutable::parse($date)->startOfDay()->diffInDays($this->start, true);
            $index = (int) min($count - 1, floor($offset / $size));
            $series[$index] += (float) $value;
        }

        return $series;
    }
}
