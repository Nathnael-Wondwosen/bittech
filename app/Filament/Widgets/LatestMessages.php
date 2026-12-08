<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Messages\MessageResource;
use App\Models\Message;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The five newest website messages, unread first. */
class LatestMessages extends TableWidget
{
    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest messages')
            ->query(Message::query()->orderByRaw('read_at is null desc')->latest()->limit(5))
            ->paginated(false)
            ->emptyStateHeading('No messages yet')
            ->emptyStateIcon('heroicon-o-inbox')
            ->headerActions([
                Action::make('inbox')->label('Open inbox')->link()->url(MessageResource::getUrl('index')),
            ])
            ->columns([
                TextColumn::make('name')
                    ->label('From')
                    ->weight(fn (Message $m) => $m->read_at ? null : 'bold')
                    ->description(fn (Message $m) => str($m->subject ?: $m->body)->limit(38))
                    ->icon(fn (Message $m) => $m->read_at ? null : 'heroicon-s-envelope')
                    ->iconColor('primary'),
                TextColumn::make('created_at')
                    ->label('')
                    ->since()
                    ->color('gray')
                    ->size('xs')
                    ->alignEnd(),
            ])
            ->recordUrl(fn (Message $m) => MessageResource::getUrl('view', ['record' => $m]));
    }
}
