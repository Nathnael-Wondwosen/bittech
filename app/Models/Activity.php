<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * One line of the audit trail. Written by the LogsActivity trait and the login listener;
 * never edited. Entries older than a year are pruned automatically.
 */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_log';

    protected $guarded = ['id'];

    /** Set by console jobs whose changes staff should see in the audit trail. */
    public static bool $logConsole = false;

    /** Never stored in the log. */
    public const HIDDEN_FIELDS = [
        'password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes',
        'created_at', 'updated_at', 'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForSubject(Builder $query, Model $subject): Builder
    {
        return $query->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey());
    }

    /** Short type name for display: "Booking", "Vehicle"... */
    public function getSubjectNameAttribute(): string
    {
        return $this->subject_type ? Str::headline(class_basename($this->subject_type)) : '—';
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>|null  $changes
     */
    public static function record(string $event, ?Model $subject = null, ?array $changes = null, ?string $label = null, ?int $userId = null): void
    {
        // Seeders, migrations and other console commands are not user activity, except jobs that
        // change business data on their own (they set $logConsole, e.g. bookings:expire).
        if (app()->runningInConsole() && ! app()->runningUnitTests() && ! static::$logConsole) {
            return;
        }

        try {
            static::query()->create([
                'user_id' => $userId ?? Auth::id(),
                'event' => $event,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'subject_label' => Str::limit($label ?? static::labelFor($subject), 250),
                'changes' => $changes ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);

            // Keep the table small: occasionally drop entries older than a year.
            if (random_int(1, 200) === 1) {
                static::query()->where('created_at', '<', now()->subYear())->delete();
            }
        } catch (Throwable $e) {
            report($e); // the audit trail must never break the action being audited
        }
    }

    public static function labelFor(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        foreach (['reference', 'full_name', 'title', 'name', 'key', 'email'] as $attribute) {
            try {
                $value = $subject->getAttribute($attribute);
            } catch (Throwable) {
                $value = null;
            }
            if (filled($value) && is_scalar($value)) {
                return (string) $value;
            }
        }

        return '#'.$subject->getKey();
    }
}
