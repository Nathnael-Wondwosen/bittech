<?php

namespace App\Filament\Resources\Messages\Schemas;

use App\Models\Message;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Message')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('subject')
                            ->label('Interested in')
                            ->placeholder('—')
                            ->weight('bold'),
                        TextEntry::make('vehicle.full_name')
                            ->label('Vehicle')
                            ->visible(fn (Message $r) => $r->vehicle_id !== null),
                        TextEntry::make('body')
                            ->hiddenLabel()
                            ->prose()
                            ->formatStateUsing(fn (string $state) => nl2br(e($state)))
                            ->html(),
                    ]),
                Section::make('From')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('phone')
                            ->url(fn (Message $r) => 'tel:'.preg_replace('/[^0-9+]/', '', $r->phone))
                            ->copyable(),
                        TextEntry::make('email')
                            ->placeholder('—')
                            ->url(fn (Message $r) => $r->email ? 'mailto:'.$r->email : null)
                            ->copyable(),
                        TextEntry::make('type')->badge(),
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime('D, M j, Y H:i'),
                    ]),
            ]);
    }
}
