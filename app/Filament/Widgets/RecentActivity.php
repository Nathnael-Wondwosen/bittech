<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Activities\ActivityResource;
use App\Models\Activity;
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

/** What the team has been doing: the newest entries of the activity log (administrators only). */
class RecentActivity extends Widget
{
    protected static ?int $sort = 12;

    protected string $view = 'filament.widgets.recent-activity';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return ActivityResource::canAccess();
    }

    protected function getViewData(): array
    {
        $entries = Activity::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Activity $a) => [
                'who' => $a->user?->name ?? 'Website',
                'initials' => $a->user ? Str::of($a->user->name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('') : 'W',
                'sentence' => $this->sentence($a),
                'detail' => $this->detail($a),
                'event' => $a->event,
                'when' => $a->created_at,
            ]);

        return [
            'entries' => $entries,
            'url' => ActivityResource::getUrl('index'),
        ];
    }

    private function sentence(Activity $a): string
    {
        $thing = Str::lower($a->subject_name);
        $label = $a->subject_label ? " {$a->subject_label}" : '';

        return match ($a->event) {
            'login' => 'signed in',
            'created' => "added {$thing}{$label}",
            'deleted' => "deleted {$thing}{$label}",
            'status' => "changed the status of {$thing}{$label}",
            default => "updated {$thing}{$label}",
        };
    }

    /** "Status: Pending → Confirmed" or "Changed daily rate, photos". */
    private function detail(Activity $a): ?string
    {
        $changes = $a->changes ?? [];

        if (isset($changes['status']) && is_array($changes['status'])) {
            [$from, $to] = array_pad(array_values($changes['status']), 2, null);

            return Str::headline((string) $from).' → '.Str::headline((string) $to);
        }

        if ($changes && $a->event === 'updated') {
            return 'Changed '.collect(array_keys($changes))->take(3)->map(fn ($k) => Str::lower(Str::headline($k)))->implode(', ')
                .(count($changes) > 3 ? ' and '.(count($changes) - 3).' more' : '');
        }

        return null;
    }
}
