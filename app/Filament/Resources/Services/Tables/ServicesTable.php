<?php

namespace App\Filament\Resources\Services\Tables;

use App\Models\Service;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->description('Drag rows to change the order services appear on the website.')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label('')
                    ->collection(Service::MEDIA_COVER)
                    ->conversion('card')
                    ->imageWidth(72)
                    ->imageHeight(48),
                TextColumn::make('title')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (Service $record) => str($record->summary)->limit(90)),
                ToggleColumn::make('is_active')
                    ->label('On website'),
                TextColumn::make('updated_at')
                    ->since()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
