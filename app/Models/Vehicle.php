<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\BookingStatus;
use App\Enums\FuelType;
use App\Enums\ListingType;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Vehicle extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const MEDIA_GALLERY = 'gallery';

    protected $fillable = [
        'vehicle_category_id', 'make', 'model', 'year', 'slug', 'plate_number', 'color',
        'transmission', 'fuel_type', 'seats', 'doors', 'luggage', 'engine', 'features', 'description',
        'listing_type', 'daily_rate', 'weekly_rate', 'monthly_rate', 'driver_daily_rate', 'driver_required',
        'deposit_amount', 'sale_price', 'status', 'is_featured', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'transmission' => Transmission::class,
            'fuel_type' => FuelType::class,
            'listing_type' => ListingType::class,
            'status' => VehicleStatus::class,
            'features' => 'array',
            'year' => 'integer',
            'seats' => 'integer',
            'doors' => 'integer',
            'luggage' => 'integer',
            'daily_rate' => 'decimal:2',
            'weekly_rate' => 'decimal:2',
            'monthly_rate' => 'decimal:2',
            'driver_daily_rate' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'driver_required' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $vehicle) {
            if (blank($vehicle->slug)) {
                $vehicle->slug = static::uniqueSlug($vehicle);
            }
        });

        // Backstops for every delete path (admin buttons, bulk actions, tinker). Returning false cancels.
        // forceDeleting fires before the media library's own "deleting" hook, so photos are never
        // removed for a vehicle that is then kept.
        static::forceDeleting(fn (self $vehicle) => $vehicle->canBeForceDeleted() ? null : false);
        static::deleting(fn (self $vehicle) => $vehicle->isForceDeleting() || ! $vehicle->hasOpenBookings() ? null : false);
    }

    protected static function uniqueSlug(self $vehicle): string
    {
        $base = Str::slug(trim("{$vehicle->make} {$vehicle->model} {$vehicle->year}"));
        $slug = $base;
        $i = 2;

        while (static::withTrashed()->where('slug', $slug)->whereKeyNot($vehicle->getKey())->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    /* ---------------------------------------------------------------- Relations */

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'vehicle_category_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /* ---------------------------------------------------------------- Scopes */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeForRent(Builder $query): Builder
    {
        return $query->whereIn('listing_type', [ListingType::Rent, ListingType::Both]);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /** Vehicles with no blocking booking overlapping [from, to] and not in maintenance. */
    public function scopeAvailableBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query
            ->where('status', '!=', VehicleStatus::Maintenance)
            ->whereDoesntHave('bookings', fn (Builder $q) => $q->overlapping($from, $to));
    }

    /* ---------------------------------------------------------------- Accessors */

    protected function name(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->make} {$this->model}"));
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->make} {$this->model} {$this->year}"));
    }

    public function isAvailableBetween(CarbonInterface $from, CarbonInterface $to): bool
    {
        return $this->status->isBookable()
            && ! $this->bookings()->overlapping($from, $to)->exists();
    }

    /**
     * Bookings that still need this vehicle: pending or confirmed ones that have not ended yet,
     * and any booking where the car is out right now (even an overdue one).
     */
    public function openBookings(): HasMany
    {
        return $this->bookings()
            ->whereIn('status', BookingStatus::blocking())
            ->where(fn ($q) => $q
                ->where('status', BookingStatus::Active)
                ->orWhereDate('return_date', '>=', today()));
    }

    public function hasOpenBookings(): bool
    {
        return $this->openBookings()->exists();
    }

    /** Booking history keeps the vehicle row (restrictOnDelete), so only a vehicle never booked can be erased. */
    public function canBeForceDeleted(): bool
    {
        return $this->bookings()->doesntExist();
    }

    public function hasBlockingBookingToday(): bool
    {
        $today = now()->startOfDay();

        return $this->bookings()
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('pickup_date', '<=', $today)
            ->whereDate('return_date', '>=', $today)
            ->exists();
    }

    /* ---------------------------------------------------------------- Media */

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_GALLERY)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 480, 320)
            ->format('webp')->quality(78)
            ->nonQueued();

        $this->addMediaConversion('card')
            ->fit(Fit::Crop, 800, 533)
            ->format('webp')->quality(78)
            ->nonQueued();

        $this->addMediaConversion('large')
            ->fit(Fit::Max, 1600, 1067)
            ->format('webp')->quality(80)
            ->nonQueued();
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia(self::MEDIA_GALLERY);

        return $media?->getUrl($conversion) ?: null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
