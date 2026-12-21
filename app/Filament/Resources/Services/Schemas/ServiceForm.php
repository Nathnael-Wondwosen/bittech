<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Models\Service;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ServiceForm
{
    /** Icons offered to staff — kept short so the choice stays simple. */
    public const ICONS = [
        'heroicon-o-truck' => 'Truck / vehicles',
        'heroicon-o-key' => 'Key / rental',
        'heroicon-o-globe-alt' => 'Globe / import',
        'heroicon-o-cube' => 'Box / logistics',
        'heroicon-o-building-office-2' => 'Building / industry',
        'heroicon-o-cog-6-tooth' => 'Gear / machinery',
        'heroicon-o-presentation-chart-line' => 'Chart / consultancy',
        'heroicon-o-banknotes' => 'Money / investment',
        'heroicon-o-briefcase' => 'Briefcase / business',
        'heroicon-o-wrench-screwdriver' => 'Tools / maintenance',
        'heroicon-o-shield-check' => 'Shield / insurance',
        'heroicon-o-user-group' => 'People / team',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make()
                        ->columns(2)
                        ->schema([
                            TextInput::make('title')
                                ->required()
                                ->maxLength(120)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                            TextInput::make('slug')
                                ->label('Web address')
                                ->prefix('/services/')
                                ->required()
                                ->alphaDash()
                                ->maxLength(140)
                                ->unique(ignoreRecord: true),
                            Textarea::make('summary')
                                ->label('Short summary')
                                ->helperText('Shown on the service cards (max 300 characters).')
                                ->required()
                                ->rows(2)
                                ->maxLength(300)
                                ->columnSpanFull(),
                            RichEditor::make('description')
                                ->label('Full description')
                                ->toolbarButtons([['bold', 'italic', 'link'], ['h3', 'bulletList', 'orderedList'], ['undo', 'redo']])
                                ->columnSpanFull(),
                            TagsInput::make('highlights')
                                ->label('Key points')
                                ->placeholder('Add a point and press Enter')
                                ->columnSpanFull(),
                        ]),
                    Section::make('Detail page')
                        ->description('Shown on this service\'s own page. A part you leave empty is hidden.')
                        ->collapsible()
                        ->schema([
                            self::titledList('offerings', 'What we offer', 'Add a service'),
                            TagsInput::make('audiences')->label('Who it is for')->placeholder('Add any kind of client and press Enter'),
                            self::titledList('process', 'How it works (steps)', 'Add a step'),
                            TagsInput::make('requirements')->label('What we need from the client')->placeholder('Add an item and press Enter'),
                            Repeater::make('faqs')
                                ->label('Common questions')
                                ->schema([
                                    TextInput::make('question')->required()->maxLength(200),
                                    Textarea::make('answer')->required()->rows(2)->maxLength(1000),
                                ])
                                ->addActionLabel('Add a question')
                                ->defaultItems(0)
                                ->collapsed()
                                ->itemLabel(fn (array $state) => $state['question'] ?? null),
                        ]),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Display')
                        ->schema([
                            Toggle::make('is_active')
                                ->label('Show on website')
                                ->default(true),
                            Select::make('icon')
                                ->options(self::ICONS)
                                ->default('heroicon-o-briefcase'),
                            SpatieMediaLibraryFileUpload::make('cover')
                                ->label('Cover image')
                                ->collection(Service::MEDIA_COVER)
                                ->image()
                                ->imageEditor()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(5120),
                        ]),
                ]),
            ]);
    }

    private static function titledList(string $name, string $label, string $add): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->schema([
                TextInput::make('title')->required()->maxLength(120),
                Textarea::make('text')->required()->rows(2)->maxLength(600),
            ])
            ->addActionLabel($add)
            ->defaultItems(0)
            ->reorderable()
            ->collapsed()
            ->itemLabel(fn (array $state) => $state['title'] ?? null);
    }
}
