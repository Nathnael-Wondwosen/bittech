<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Enums\FuelType;
use App\Enums\ListingType;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class VehicleForm
{
    public const FEATURE_SUGGESTIONS = [
        'Air conditioning', 'Bluetooth / USB', 'Power steering', 'Insurance included', '4x4',
        'Reverse camera', 'GPS navigation', 'Cruise control', 'Leather seats', 'Roof rack',
        'Child seat on request', 'Unlimited mileage',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    self::identitySection(),
                    self::photosSection(),
                    self::specsSection(),
                    self::pricingSection(),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    self::visibilitySection(),
                ]),
            ]);
    }

    private static function identitySection(): Section
    {
        return Section::make('Vehicle')
            ->columns(2)
            ->schema([
                Select::make('vehicle_category_id')
                    ->label('Category')
                    ->relationship('category', 'name', fn ($query) => $query->orderBy('sort_order'))
                    ->preload()
                    ->required(),
                TextInput::make('year')
                    ->numeric()
                    ->minValue(1980)
                    ->maxValue((int) date('Y') + 1),
                TextInput::make('make')
                    ->placeholder('Toyota')
                    ->required()
                    ->maxLength(60),
                TextInput::make('model')
                    ->placeholder('Land Cruiser Prado')
                    ->required()
                    ->maxLength(80),
                TextInput::make('color')
                    ->maxLength(40),
                TextInput::make('plate_number')
                    ->label('Plate number')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->helperText('Internal only — not shown on the website.'),
                TextInput::make('slug')
                    ->label('Web address')
                    ->prefix('/vehicles/')
                    ->alphaDash()
                    ->maxLength(160)
                    ->unique(ignoreRecord: true)
                    ->helperText('Leave empty to create it automatically from make, model and year.')
                    ->columnSpanFull(),
            ]);
    }

    private static function photosSection(): Section
    {
        return Section::make('Photos')
            ->description('The first photo is used as the cover. Drag to reorder. JPG, PNG or WebP up to 5 MB — they are compressed automatically.')
            ->schema([
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->hiddenLabel()
                    ->collection(Vehicle::MEDIA_GALLERY)
                    ->multiple()
                    ->reorderable()
                    ->image()
                    ->imageEditor()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->maxFiles(12)
                    ->panelLayout('grid'),
            ]);
    }

    private static function specsSection(): Section
    {
        return Section::make('Specifications')
            ->columns(3)
            ->schema([
                ToggleButtons::make('transmission')
                    ->options(Transmission::class)
                    ->inline()
                    ->required()
                    ->default(Transmission::Automatic),
                Select::make('fuel_type')
                    ->label('Fuel')
                    ->options(FuelType::class)
                    ->required()
                    ->default(FuelType::Petrol),
                TextInput::make('engine')
                    ->placeholder('2.8L')
                    ->maxLength(40),
                TextInput::make('seats')
                    ->numeric()->minValue(1)->maxValue(60)
                    ->required()
                    ->default(5),
                TextInput::make('doors')
                    ->numeric()->minValue(2)->maxValue(6),
                TextInput::make('luggage')
                    ->label('Bags')
                    ->numeric()->minValue(0)->maxValue(30),
                TagsInput::make('features')
                    ->suggestions(self::FEATURE_SUGGESTIONS)
                    ->placeholder('Add a feature and press Enter')
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->rows(4)
                    ->maxLength(3000)
                    ->columnSpanFull(),
            ]);
    }

    private static function pricingSection(): Section
    {
        $forRent = fn (Get $get): bool => self::listingType($get)->isForRent();
        $forSale = fn (Get $get): bool => self::listingType($get)->isForSale();

        return Section::make('Pricing (ETB)')
            ->columns(3)
            ->schema([
                ToggleButtons::make('listing_type')
                    ->label('Listed as')
                    ->options(ListingType::class)
                    ->inline()
                    ->live()
                    ->required()
                    ->default(ListingType::Rent)
                    ->columnSpanFull(),

                TextInput::make('daily_rate')
                    ->label('Daily rate')
                    ->numeric()->minValue(0)->step(50)
                    ->suffix('ETB / day')
                    ->required($forRent)
                    ->visible($forRent),
                TextInput::make('weekly_rate')
                    ->label('Rate for 7+ days')
                    ->numeric()->minValue(0)->step(50)
                    ->suffix('ETB / day')
                    ->helperText('Optional discount')
                    ->lte('daily_rate')
                    ->visible($forRent),
                TextInput::make('monthly_rate')
                    ->label('Rate for 30+ days')
                    ->numeric()->minValue(0)->step(50)
                    ->suffix('ETB / day')
                    ->helperText('Optional discount')
                    ->visible($forRent),
                TextInput::make('driver_daily_rate')
                    ->label('Driver fee')
                    ->numeric()->minValue(0)->step(50)
                    ->suffix('ETB / day')
                    ->helperText('Leave empty if no driver is offered')
                    ->visible($forRent),
                TextInput::make('deposit_amount')
                    ->label('Security deposit')
                    ->numeric()->minValue(0)->step(100)
                    ->suffix('ETB')
                    ->default(0)
                    ->visible($forRent),
                Toggle::make('driver_required')
                    ->label('Driver always included')
                    ->helperText('e.g. minibuses and buses')
                    ->inline(false)
                    ->visible($forRent),

                TextInput::make('sale_price')
                    ->label('Sale price')
                    ->numeric()->minValue(0)
                    ->suffix('ETB')
                    ->required($forSale)
                    ->visible($forSale),
            ]);
    }

    private static function visibilitySection(): Section
    {
        return Section::make('Status & visibility')
            ->schema([
                ToggleButtons::make('status')
                    ->options(VehicleStatus::class)
                    ->required()
                    ->default(VehicleStatus::Available)
                    ->helperText('"In Maintenance" hides the car from booking. Date availability is checked automatically against bookings.'),
                Toggle::make('is_published')
                    ->label('Show on website')
                    ->default(true),
                Toggle::make('is_featured')
                    ->label('Feature on home page'),
                TextInput::make('sort_order')
                    ->label('Display order')
                    ->numeric()
                    ->default(0)
                    ->helperText('Lower numbers appear first.'),
            ]);
    }

    private static function listingType(Get $get): ListingType
    {
        $value = $get('listing_type');

        return $value instanceof ListingType ? $value : (ListingType::tryFrom((string) $value) ?? ListingType::Rent);
    }
}
