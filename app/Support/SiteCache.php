<?php

namespace App\Support;

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Cache;

/** Public-page caches; flushed whenever admin content changes so the site is always current. */
class SiteCache
{
    public const KEYS = [PageController::CACHE_HOME, 'footer.services', 'sitemap.xml'];

    public static function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }
}
