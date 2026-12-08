<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Writes created / updated / deleted entries to the activity log, with the fields that changed
 * (old → new). Sensitive fields are never logged; long values are shortened.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => Activity::record('created', $model));

        static::updated(function (Model $model) {
            $changes = [];

            foreach ($model->getChanges() as $field => $new) {
                if (in_array($field, Activity::HIDDEN_FIELDS, true)) {
                    continue;
                }
                $changes[$field] = [static::loggable($model->getPrevious()[$field] ?? null), static::loggable($new)];
            }

            if ($changes !== []) {
                Activity::record(array_key_exists('status', $changes) ? 'status' : 'updated', $model, $changes);
            }
        });

        static::deleted(fn (Model $model) => Activity::record('deleted', $model));
    }

    private static function loggable(mixed $value): mixed
    {
        $value = match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i'),
            is_array($value) || is_object($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => $value,
        };

        return is_string($value) ? Str::limit(strip_tags($value), 160) : $value;
    }
}
