<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\Activity;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Read-only audit trail (administrators only). */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $modelLabel = 'activity';

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    private const EVENT_COLORS = [
        'created' => 'success',
        'updated' => 'info',
        'status' => 'warning',
        'deleted' => 'danger',
        'login' => 'gray',
    ];

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                TextEntry::make('created_at')->label('When')->dateTime('M j, Y H:i'),
                TextEntry::make('user.name')->label('Who')->placeholder('Website / system'),
                TextEntry::make('event')->badge()->color(fn (string $state) => self::EVENT_COLORS[$state] ?? 'gray'),
                TextEntry::make('subject_name')->label('Record type'),
                TextEntry::make('subject_label')->label('Record'),
                TextEntry::make('ip')->label('IP address')->placeholder('—'),
            ]),
            KeyValueEntry::make('changes')
                ->label('Changes (old → new)')
                ->keyLabel('Field')
                ->valueLabel('Old → new')
                ->state(fn (Activity $record) => collect($record->changes ?? [])
                    ->mapWithKeys(fn ($pair, $field) => [str($field)->headline()->toString() => self::pair($pair)])
                    ->all())
                ->columnSpanFull()
                ->visible(fn (Activity $record) => filled($record->changes)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, H:i')
                    ->description(fn (Activity $r) => $r->created_at?->diffForHumans())
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->placeholder('Website')
                    ->searchable(),
                TextColumn::make('event')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'status' ? 'Status change' : ucfirst($state))
                    ->color(fn (string $state) => self::EVENT_COLORS[$state] ?? 'gray'),
                TextColumn::make('subject_name')->label('Type'),
                TextColumn::make('subject_label')
                    ->label('Record')
                    ->searchable()
                    ->weight('medium')
                    ->limit(40),
                TextColumn::make('changes')
                    ->label('What changed')
                    ->state(fn (Activity $r) => collect($r->changes ?? [])->keys()->map(fn ($k) => str($k)->headline())->join(', '))
                    ->placeholder('—')
                    ->limit(50)
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Who')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('event')
                    ->options(['created' => 'Created', 'updated' => 'Updated', 'status' => 'Status change', 'deleted' => 'Deleted', 'login' => 'Sign-in']),
                SelectFilter::make('subject_type')
                    ->label('Type')
                    ->options(fn () => Activity::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type')
                        ->mapWithKeys(fn ($t) => [$t => str(class_basename($t))->headline()->toString()])),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([
                ViewAction::make()->modalHeading(fn (Activity $r) => $r->subject_name.': '.$r->subject_label),
            ])
            ->emptyStateHeading('No activity yet')
            ->emptyStateDescription('Changes made in the admin and new website bookings will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }

    private static function pair(mixed $pair): string
    {
        [$old, $new] = is_array($pair) && count($pair) === 2 ? array_values($pair) : [null, $pair];
        $show = fn ($v) => $v === null || $v === '' ? '(empty)' : (is_bool($v) ? ($v ? 'Yes' : 'No') : (string) $v);

        return $show($old).'  →  '.$show($new);
    }
}
