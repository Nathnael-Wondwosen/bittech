<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Proves the cron job behind the scheduler is really running (the launch checklist reads it).
 * Kept in a file under storage/app rather than the cache, because every deploy clears the cache.
 */
class SchedulerHeartbeat
{
    public static function record(): void
    {
        File::put(self::path(), now()->toIso8601String());
    }

    public static function lastRun(): ?CarbonImmutable
    {
        try {
            return File::exists(self::path()) ? CarbonImmutable::parse(trim(File::get(self::path()))) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** The scheduled jobs run hourly during the day, so a gap of more than a day means cron stopped. */
    public static function isHealthy(): bool
    {
        $last = self::lastRun();

        return $last !== null && $last->gt(now()->subHours(26));
    }

    private static function path(): string
    {
        return storage_path('app/schedule-heartbeat');
    }
}
