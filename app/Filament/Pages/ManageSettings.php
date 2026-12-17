<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use App\Support\LegalText;
use App\Support\SiteCache;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Cache;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Website settings (contact details, hours, company text, social links).
 * Stored in the `settings` table and cached; saving clears the cache so the
 * public site updates immediately.
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Website settings';

    protected static ?string $title = 'Website settings';

    protected static ?int $navigationSort = 1;

    /** Every key this page manages. Anything else in the table is left untouched. */
    private const KEYS = [
        'company_name', 'registration_no', 'tagline', 'hero_title', 'hero_subtitle',
        'phone', 'whatsapp', 'email', 'address', 'opening_hours', 'map_latitude', 'map_longitude',
        'about', 'vision', 'mission', 'booking_notice', 'social', 'terms', 'privacy',
        'hero_script', 'hero_image', 'about_image', 'testimonials',
    ];

    private const LEGAL_TOOLBAR = [['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']];

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill([
            'terms' => LegalText::terms(),
            'privacy' => LegalText::privacy(),
            ...array_filter(array_intersect_key(Setting::allCached(), array_flip(self::KEYS)), fn ($v) => $v !== null),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs([
                    Tab::make('Contact')
                        ->icon(Heroicon::OutlinedPhone)
                        ->columns(2)
                        ->schema([
                            TextInput::make('phone')
                                ->tel()->required()->maxLength(30)
                                ->helperText('Shown on the website and used for the Call button.'),
                            TextInput::make('whatsapp')
                                ->label('WhatsApp number')
                                ->prefix('+')
                                ->regex('/^\d{9,15}$/')
                                ->validationMessages(['regex' => 'Digits only, with country code, e.g. 251911234567.'])
                                ->maxLength(15),
                            TextInput::make('email')
                                ->email()->required()->maxLength(150)
                                ->helperText('Booking and contact notifications are sent here.'),
                            TextInput::make('address')
                                ->required()->maxLength(255),
                            TextInput::make('map_latitude')
                                ->numeric()->minValue(-90)->maxValue(90)
                                ->helperText('Right-click the office in Google Maps to copy its coordinates.'),
                            TextInput::make('map_longitude')
                                ->numeric()->minValue(-180)->maxValue(180),
                            // One compact row per line ("Monday – Friday | 8:30 AM – 5:30 PM").
                            Repeater::make('opening_hours')
                                ->table([
                                    TableColumn::make('Days')->markAsRequired(),
                                    TableColumn::make('Hours')->markAsRequired(),
                                ])
                                ->schema([
                                    TextInput::make('days')->required()->maxLength(40)->placeholder('Monday – Friday'),
                                    TextInput::make('hours')->required()->maxLength(40)->placeholder('8:30 AM – 5:30 PM'),
                                ])
                                ->addActionLabel('Add a line')
                                ->reorderable()
                                ->defaultItems(1)
                                ->maxItems(7)
                                ->columnSpanFull(),
                        ]),
                    Tab::make('Company')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->columns(2)
                        ->schema([
                            TextInput::make('company_name')->required()->maxLength(120),
                            TextInput::make('registration_no')->label('Registration No.')->required()->maxLength(60),
                            Textarea::make('about')->rows(4)->maxLength(2000)->columnSpanFull(),
                            Textarea::make('vision')->rows(2)->maxLength(500),
                            Textarea::make('mission')->rows(2)->maxLength(500),
                        ]),
                    Tab::make('Home page')
                        ->icon(Heroicon::OutlinedHome)
                        ->schema([
                            TextInput::make('hero_title')->label('Headline')->required()->maxLength(80),
                            TextInput::make('hero_script')
                                ->label('Handwritten line')
                                ->helperText('Short phrase shown in script under the company name, e.g. "Drive with confidence".')
                                ->maxLength(32),
                            Textarea::make('hero_subtitle')->label('Sub-headline')->rows(2)->maxLength(240),
                            TextInput::make('tagline')->maxLength(120),
                            FileUpload::make('hero_image')
                                ->label('Hero photo')
                                ->helperText('Full-width background of the home page banner. Use a wide landscape photo of your cars (at least 1920 × 1080), with the cars on the right half: the left side is darkened for the text. Leave empty to show the featured car on a plain navy background.')
                                ->image()
                                ->imageEditor()
                                ->imageEditorAspectRatios(['16:9'])
                                ->disk('public')->directory('site')->visibility('public')
                                ->maxSize(5120)
                                ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg']),
                            FileUpload::make('about_image')
                                ->label('About section image')
                                ->helperText('Cars shown on the curved shape in the About section. Transparent PNG recommended.')
                                ->image()
                                ->disk('public')->directory('site')->visibility('public')
                                ->maxSize(3072)
                                ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg']),
                            Textarea::make('booking_notice')
                                ->label('Booking requirements notice')
                                ->helperText('Shown on the booking page, e.g. documents needed at pickup.')
                                ->rows(2)->maxLength(500),
                        ]),
                    Tab::make('Social')
                        ->icon(Heroicon::OutlinedShare)
                        ->columns(2)
                        ->schema([
                            TextInput::make('social.facebook')->label('Facebook')->url()->maxLength(255),
                            TextInput::make('social.telegram')->label('Telegram')->url()->maxLength(255),
                            TextInput::make('social.instagram')->label('Instagram')->url()->maxLength(255),
                            TextInput::make('social.linkedin')->label('LinkedIn')->url()->maxLength(255),
                        ]),
                    Tab::make('Testimonials')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->schema([
                            Repeater::make('testimonials')
                                ->label('Customer reviews')
                                ->helperText('Only add real reviews from real customers, with their permission. The section is hidden on the website while this list is empty.')
                                ->schema([
                                    TextInput::make('name')->required()->maxLength(60),
                                    TextInput::make('origin')->label('Company or city')->maxLength(60),
                                    Select::make('rating')->options([5 => '★★★★★', 4 => '★★★★☆', 3 => '★★★☆☆'])->default(5)->required(),
                                    Textarea::make('quote')->required()->rows(3)->maxLength(400)->columnSpanFull(),
                                ])
                                ->columns(3)
                                ->reorderable()
                                ->collapsible()
                                ->itemLabel(fn (array $state) => $state['name'] ?? null)
                                ->maxItems(9)
                                ->defaultItems(0),
                        ]),
                    Tab::make('Legal')
                        ->icon(Heroicon::OutlinedScale)
                        ->schema([
                            RichEditor::make('terms')
                                ->label('Rental terms & conditions')
                                ->helperText('Shown at /terms and linked from the booking form. Have this reviewed by your lawyer.')
                                ->toolbarButtons(self::LEGAL_TOOLBAR)
                                ->required(),
                            RichEditor::make('privacy')
                                ->label('Privacy policy')
                                ->helperText('Shown at /privacy.')
                                ->toolbarButtons(self::LEGAL_TOOLBAR)
                                ->required(),
                        ]),
                ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewWebsite')
                ->label('View website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('home'), shouldOpenInNewTab: true),
            Action::make('refreshCache')
                ->label('Refresh website cache')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('The website caches pages for speed and refreshes them automatically when you save changes. Use this if something still looks out of date.')
                ->action(function () {
                    SiteCache::flush();
                    Cache::forget(Setting::CACHE_KEY);

                    Notification::make()->success()->title('Website cache refreshed')->send();
                }),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data) {
            foreach (self::KEYS as $key) {
                if (array_key_exists($key, $data)) {
                    Setting::put($key, $data[$key]);
                }
            }
        });

        Notification::make()->success()->title('Settings saved')->body('The website has been updated.')->send();
    }
}
