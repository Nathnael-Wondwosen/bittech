<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Brand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Simple cached key/value store for editable site settings
 * (phone, email, address, hours, social links, hero text...).
 */
class Setting extends Model
{
    use LogsActivity;

    public const CACHE_KEY = 'settings.all';

    /** Settings fixed in code: always these values, whatever is stored, and not editable in the admin. */
    public const FIXED = ['company_name' => Brand::COMPANY];

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** @return array<string, mixed> */
    public static function allCached(): array
    {
        return [...Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all()), ...self::FIXED];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
