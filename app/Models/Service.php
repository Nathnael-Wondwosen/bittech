<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Service extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity;

    public const MEDIA_COVER = 'cover';

    protected $fillable = ['title', 'slug', 'icon', 'summary', 'description', 'highlights', 'sort_order', 'is_active',
        'offerings', 'audiences', 'process', 'requirements', 'faqs'];

    protected function casts(): array
    {
        return [
            'highlights' => 'array',
            'offerings' => 'array',
            'audiences' => 'array',
            'process' => 'array',
            'requirements' => 'array',
            'faqs' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $service) {
            $service->slug = $service->slug ?: Str::slug($service->title);
        });
    }

    /** The car sector links into the fleet and booking pages. */
    public function isRental(): bool
    {
        return str_contains($this->slug, 'car') || str_contains($this->slug, 'rent');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COVER)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->fit(Fit::Crop, 800, 533)
            ->format('webp')->quality(78)
            ->nonQueued();

        $this->addMediaConversion('large')
            ->fit(Fit::Max, 1600, 900)
            ->format('webp')->quality(80)
            ->nonQueued();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
