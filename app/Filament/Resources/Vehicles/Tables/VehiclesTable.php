<?php

namespace App\Filament\Resources\Vehicles\Tables;

use App\Enums\ListingType;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class VehiclesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label('')
                    ->collection(Vehicle::MEDIA_GALLERY)
                    ->conversion('thumb')
                    ->limit(1)
                    ->imageWidth(72)
                    ->imageHeight(48),
                TextColumn::make('make')
                    ->label('Vehicle')
                    ->formatStateUsing(fn (Vehicle $record) => $record->full_name)
                    ->description(fn (Vehicle $record) => $record->category?->name)
                    ->searchable(['make', 'model', 'plate_number'])
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('plate_number')
                    ->label('Plate')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('daily_rate')
                    ->label('Per day')
                    ->money('ETB')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('listing_type')
                    ->label('Listed as')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('transmission')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('seats')
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_published')
                    ->label('Online'),
                ToggleColumn::make('is_featured')
                    ->label('Featured'),
                TextColumn::make('updated_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('vehicle_category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                SelectFilter::make('status')
                    ->options(VehicleStatus::class),
                SelectFilter::make('listing_type')
                    ->label('Listed as')
                    ->options(ListingType::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('markAvailable')
                        ->label('Mark available')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (Vehicle $record) => $record->status !== VehicleStatus::Available)
                        ->action(fn (Vehicle $record) => self::setStatus($record, VehicleStatus::Available)),
                    Action::make('markRented')
                        ->label('Mark rented')
                        ->icon(Heroicon::OutlinedKey)
                        ->color('warning')
                        ->visible(fn (Vehicle $record) => $record->status !== VehicleStatus::Rented)
                        ->action(fn (Vehicle $record) => self::setStatus($record, VehicleStatus::Rented)),
                    Action::make('markMaintenance')
                        ->label('Send to maintenance')
                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->color('gray')
                        ->visible(fn (Vehicle $record) => $record->status !== VehicleStatus::Maintenance)
                        ->action(fn (Vehicle $record) => self::setStatus($record, VehicleStatus::Maintenance)),
                    Action::make('viewOnSite')
                        ->label('View on website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Vehicle $record) => url('/vehicles/'.$record->slug), shouldOpenInNewTab: true)
                        ->visible(fn (Vehicle $record) => $record->is_published && ! $record->trashed()),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Show on website')
                        ->icon(Heroicon::OutlinedEye)
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unpublish')
                        ->label('Hide from website')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => false]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function setStatus(Vehicle $vehicle, VehicleStatus $status): void
    {
        $vehicle->update(['status' => $status]);

        Notification::make()
            ->success()
            ->title("{$vehicle->name} is now {$status->getLabel()}")
            ->send();
    }
}
