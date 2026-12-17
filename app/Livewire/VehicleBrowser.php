<?php

namespace App\Livewire;

use App\Enums\ListingType;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * Fleet catalogue with instant filters. Every filter lives in the URL, so results can be
 * shared, bookmarked and survive the back button.
 */
class VehicleBrowser extends Component
{
    use WithPagination;

    /** Return date suggested when the chosen one doesn't fit the pickup date. Also used in resources/js/app.js. */
    public const DEFAULT_TRIP_DAYS = 3;

    public const SORTS = [
        'recommended' => 'Recommended',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'newest' => 'Newest models',
    ];

    #[Url(except: 'rent')]
    public string $listing = 'rent';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $transmission = '';

    #[Url(except: '')]
    public string $seats = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'recommended')]
    public string $sort = 'recommended';

    /** Dates from a link or search form: repair a missing or too early return date instead of ignoring both. */
    public function mount(): void
    {
        $from = $this->parse($this->from);

        if ($from && $from->gte(today()) && $this->dateRange() === null) {
            $this->to = $from->addDays(self::DEFAULT_TRIP_DAYS)->toDateString();
        }
    }

    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }

        if ($property === 'from' && $this->dateRange() === null && $this->parse($this->from)) {
            $this->to = $this->parse($this->from)->addDays(self::DEFAULT_TRIP_DAYS)->toDateString();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['category', 'from', 'to', 'transmission', 'seats', 'status', 'sort']);
        $this->resetPage();
    }

    public function clearDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    #[Computed(persist: true, seconds: 600)]
    public function categories(): Collection
    {
        return VehicleCategory::active()->get(['id', 'name', 'slug']);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    public function dateRange(): ?array
    {
        $from = $this->parse($this->from);
        $to = $this->parse($this->to);

        if (! $from || ! $to || $from->lt(today()) || $to->lt($from) || $from->diffInDays($to) > 365) {
            return null;
        }

        return [$from, $to];
    }

    public function activeFilterCount(): int
    {
        return collect([$this->category, $this->transmission, $this->seats, $this->status])->filter()->count()
            + ($this->dateRange() ? 1 : 0);
    }

    public function render(): View
    {
        $range = $this->listing === 'rent' ? $this->dateRange() : null;

        $query = Vehicle::query()
            ->published()
            ->where('status', '!=', VehicleStatus::Maintenance)
            ->with(['media', 'category'])
            ->when($this->listing === 'sale',
                fn (Builder $q) => $q->whereIn('listing_type', [ListingType::Sale, ListingType::Both]),
                fn (Builder $q) => $q->forRent())
            ->when($this->category, fn (Builder $q, $slug) => $q->whereHas('category', fn (Builder $c) => $c->where('slug', $slug)))
            ->when(Transmission::tryFrom($this->transmission), fn (Builder $q, $t) => $q->where('transmission', $t))
            ->when((int) $this->seats > 0, fn (Builder $q) => $q->where('seats', '>=', (int) $this->seats))
            ->when($range, fn (Builder $q) => $q->availableBetween($range[0], $range[1]))
            ->when(! $range && in_array($this->status, ['available', 'rented'], true),
                fn (Builder $q) => $q->where('status', VehicleStatus::from($this->status)));

        $priceColumn = $this->listing === 'sale' ? 'sale_price' : 'daily_rate';

        match ($this->sort) {
            'price_asc' => $query->orderBy($priceColumn),
            'price_desc' => $query->orderByDesc($priceColumn),
            'newest' => $query->orderByDesc('year'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        return view('livewire.vehicle-browser', [
            'vehicles' => $query->orderBy('id')->paginate(9),
            'range' => $range,
        ]);
    }

    private function parse(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }
    }
}
