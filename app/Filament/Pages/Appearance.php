<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Theme\Theme;
use App\Support\Theme\ThemeOptions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Website → Appearance: presets, brand colours, fonts, shape and the homepage hero layout,
 * with a live preview of the real website. Changes stay a draft until "Publish".
 */
class Appearance extends Page
{
    protected string $view = 'filament.pages.appearance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Appearance';

    protected static ?int $navigationSort = 0;

    protected Width|string|null $maxContentWidth = Width::Full;

    /** Form state (the draft). */
    public ?array $data = [];

    /** The published theme, to show unsaved changes and support "Discard". */
    public array $published = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Appearance';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Colours, fonts, shape and the homepage hero. Preview every change live, then publish.';
    }

    public function mount(): void
    {
        $this->published = Theme::sanitize(Setting::get(Theme::SETTING_KEY));
        $this->form->fill($this->published);
        $this->storeDraft();
    }

    /* ================================================================== form */

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('appearance')->contained(false)->tabs([
                    $this->themeTab(),
                    $this->heroTab(),
                    $this->typographyTab(),
                    $this->shapeTab(),
                ]),
            ]);
    }

    private function themeTab(): Tab
    {
        return Tab::make('Theme')
            ->icon(Heroicon::OutlinedSwatch)
            ->schema([
                ViewField::make('preset')
                    ->hiddenLabel()
                    ->view('filament.appearance.presets')
                    ->viewData(fn () => ['presets' => ThemeOptions::presets()]),

                Section::make('Brand colours')
                    ->description('Lighter and darker shades are generated automatically from each colour.')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 3])->schema([
                            ColorPicker::make('brand')->label('Brand colour')->helperText('Buttons, links, icons')
                                ->hex()->regex('/^#[0-9a-fA-F]{6}$/')->required()->live(debounce: 350),
                            ColorPicker::make('navy')->label('Dark colour')->helperText('Hero, headings, dark bands')
                                ->hex()->regex('/^#[0-9a-fA-F]{6}$/')->required()->live(debounce: 350),
                            ColorPicker::make('gold')->label('Highlight')->helperText('Script line, accents on dark')
                                ->hex()->regex('/^#[0-9a-fA-F]{6}$/')->required()->live(debounce: 350),
                        ]),
                        ToggleButtons::make('neutral')
                            ->label('Grey tone')
                            ->helperText('Used for body text, borders and soft backgrounds.')
                            ->options(array_map(fn ($n) => $n[0], ThemeOptions::NEUTRALS))
                            ->inline()->grouped()->live(),
                        View::make('filament.appearance.palette')
                            ->viewData(fn () => $this->paletteData()),
                    ]),

                Section::make('Admin panel')
                    ->icon(Heroicon::OutlinedComputerDesktop)
                    ->compact()
                    ->schema([
                        Toggle::make('adminBrand')
                            ->label('Match the website theme in this admin panel')
                            ->helperText('The admin uses the published brand colour (buttons, highlights), dark colour (sidebar), grey tone, fonts and corner style. Off: the original BitTech red and navy.')
                            ->live(),
                    ]),
            ]);
    }

    private function heroTab(): Tab
    {
        $style = fn (Get $get) => $get('heroStyle');

        return Tab::make('Homepage hero')
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                ViewField::make('heroStyle')
                    ->hiddenLabel()
                    ->view('filament.appearance.hero-styles')
                    ->viewData(fn () => ['styles' => ThemeOptions::HERO_STYLES, 'theme' => $this->draft()]),

                Callout::make('Where is the hero text?')
                    ->description('The headline, handwritten line, sub-headline and hero photo are edited in Website settings → Home page. The slideshow can also have its own slides below.')
                    ->info()
                    ->actions([
                        Action::make('editText')->label('Edit hero text')->link()
                            ->url(ManageSettings::getUrl(['tab' => 'home-page::data::tab'])),
                    ]),

                Section::make('Background photo')
                    ->description('Used by the Cinematic slideshow (first slide) and Search first. Leave empty for the built-in photos: a car at dusk for the slideshow, a 4×4 at sunset for Search first.')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->compact()
                    ->visible(fn (Get $get) => in_array($get('heroStyle'), ThemeOptions::HEADER_OVER_STYLES, true))
                    ->schema([
                        FileUpload::make('heroPhoto')
                            ->hiddenLabel()
                            ->helperText('Wide landscape photo, at least 1920 × 1080, ideally a car with calm space on the left for the text. Shown after publishing.')
                            ->image()->imageEditor()->imageEditorAspectRatios(['16:9'])
                            ->disk('public')->directory('site/hero')->visibility('public')
                            ->maxSize(6144)
                            ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                            ->live(),
                    ]),

                Section::make('Layout')
                    ->icon(Heroicon::OutlinedViewColumns)
                    ->compact()
                    ->columns(2)
                    ->schema([
                        ToggleButtons::make('heroHeight')
                            ->label('Height')
                            ->options(array_map(fn ($h) => $h[0], ThemeOptions::HERO_HEIGHT))
                            ->inline()->grouped()->live(),
                        ToggleButtons::make('heroAlign')
                            ->label('Text alignment')
                            ->options(ThemeOptions::HERO_ALIGN)
                            ->icons(['left' => Heroicon::OutlinedBars3BottomLeft, 'center' => Heroicon::OutlinedBars3])
                            ->inline()->grouped()->live()
                            ->disabled(fn (Get $get) => $get('heroStyle') === 'split' || $get('heroStyle') === 'centered')
                            ->helperText(fn (Get $get) => in_array($get('heroStyle'), ['split', 'centered'], true) ? 'Fixed for this layout.' : null),
                        ToggleButtons::make('heroHeader')
                            ->label('Header')
                            ->options(ThemeOptions::HERO_HEADER)
                            ->icons(['solid' => Heroicon::OutlinedWindow, 'over' => Heroicon::OutlinedPhoto])
                            ->inline()->grouped()->live()
                            ->disabled(fn (Get $get) => ! in_array($get('heroStyle'), ThemeOptions::HEADER_OVER_STYLES, true))
                            ->helperText(fn (Get $get) => in_array($get('heroStyle'), ThemeOptions::HEADER_OVER_STYLES, true)
                                ? 'See-through: the menu floats in white over the photo and turns solid when visitors scroll.'
                                : 'This layout always has the white header bar.')
                            ->columnSpanFull(),
                        Slider::make('heroOverlay')
                            ->label('Photo darkening')
                            ->helperText('More darkening makes white text easier to read over busy photos.')
                            ->range(0, 100)->step(5)
                            ->tooltips()
                            ->fillTrack()
                            ->live(debounce: 400)
                            ->columnSpanFull(),
                    ]),

                Section::make('Elements')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Toggle::make('heroSearch')->label('Availability search in the hero')
                            ->helperText(fn (Get $get) => $get('heroStyle') === 'classic' ? 'Signature keeps the search just below the banner.' : 'Pickup date, return date and vehicle type.')
                            ->disabled(fn (Get $get) => $get('heroStyle') === 'classic')
                            ->live(),
                        Toggle::make('heroChips')->label('Feature chips')
                            ->helperText('Industry plant · Investment consultancy · Import & logistics · Car rent & sales')->live(),
                        Toggle::make('heroCurve')->label('Curved bottom edge')
                            ->helperText(fn (Get $get) => in_array($get('heroStyle'), ['classic', 'centered'], true) ? 'The white sweep into the next section.' : 'Not used by this layout.')
                            ->disabled(fn (Get $get) => ! in_array($get('heroStyle'), ['classic', 'centered'], true))
                            ->live(),
                        Toggle::make('heroSocial')->label('Social media links')
                            ->helperText(fn (Get $get) => $get('heroStyle') === 'classic' ? 'Links from Website settings → Social.' : 'Only shown by the Signature layout.')
                            ->disabled(fn (Get $get) => $get('heroStyle') !== 'classic')
                            ->live(),
                        Toggle::make('heroMotion')->label('Animation')
                            ->helperText('Fade-in text and a slow photo zoom. Visitors who prefer reduced motion never see it.')->live(),
                        Toggle::make('heroFigures')->label('Key figures strip')
                            ->helperText('A band of big numbers just below the hero.')->live(),
                    ]),

                Section::make('Key figures')
                    ->description('Leave empty to show facts from the site: business sectors, working steps and vehicles ready to rent.')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->compact()
                    ->visible(fn (Get $get) => (bool) $get('heroFigures'))
                    ->schema([
                        Repeater::make('heroFigureList')
                            ->hiddenLabel()
                            ->addActionLabel('Add figure')
                            ->schema([
                                TextInput::make('value')->label('Figure')->placeholder('120+')->required()->maxLength(16)->live(onBlur: true),
                                TextInput::make('label')->label('Label')->placeholder('Happy customers every month')->required()->maxLength(48)->live(onBlur: true)->columnSpan(2),
                            ])
                            ->columns(3)
                            ->maxItems(4)
                            ->defaultItems(0)
                            ->reorderable()
                            ->itemLabel(fn (array $state) => trim(($state['value'] ?? '').' '.($state['label'] ?? '')) ?: null)
                            ->live(),
                    ]),

                Section::make('Slides')
                    ->description('Leave empty to use the hero text from Website settings plus one slide for each business sector.')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->compact()
                    ->visible(fn (Get $get) => $get('heroStyle') === 'slideshow')
                    ->schema([
                        Slider::make('heroInterval')
                            ->label('Seconds per slide')
                            ->range(4, 15)->step(1)->tooltips()->fillTrack()
                            ->live(debounce: 400),
                        Repeater::make('heroSlides')
                            ->hiddenLabel()
                            ->addActionLabel('Add slide')
                            ->schema([
                                FileUpload::make('image')
                                    ->label('Photo')
                                    ->helperText('Wide landscape photo, at least 1920 × 1080. Shown after publishing.')
                                    ->image()->imageEditor()->imageEditorAspectRatios(['16:9'])
                                    ->disk('public')->directory('site/hero')->visibility('public')
                                    ->maxSize(5120)
                                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                                    ->columnSpanFull(),
                                TextInput::make('eyebrow')->label('Step label')->placeholder('Airport transfers')->maxLength(60)->live(onBlur: true),
                                TextInput::make('title')->label('Headline')->required()->maxLength(80)->live(onBlur: true),
                                TextInput::make('accent')->label('Highlighted words')->helperText('Shown after the headline in the highlight colour.')->maxLength(60)->live(onBlur: true),
                                TextInput::make('note')->label('Step note')->placeholder('Pickups at Bole arrivals')->helperText('Under the step tab, on wider screens.')->maxLength(80)->live(onBlur: true)->columnSpanFull(),
                                Textarea::make('text')->label('Text')->rows(2)->maxLength(240)->live(onBlur: true)->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->maxItems(6)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->live(),
                    ]),
            ]);
    }

    private function typographyTab(): Tab
    {
        return Tab::make('Typography')
            ->icon(Heroicon::OutlinedLanguage)
            ->schema([
                ViewField::make('headingFont')
                    ->label('Heading font')
                    ->view('filament.appearance.fonts')
                    ->viewData(fn () => ['fonts' => ThemeOptions::HEADING_FONTS, 'sample' => 'Ag', 'weight' => $this->draft()['headingWeight']]),
                ViewField::make('bodyFont')
                    ->label('Body font')
                    ->view('filament.appearance.fonts')
                    ->viewData(fn () => ['fonts' => ThemeOptions::BODY_FONTS, 'sample' => 'Aa', 'weight' => 400]),
                Section::make('Headings')
                    ->icon(Heroicon::OutlinedH1)
                    ->compact()
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema([
                        ToggleButtons::make('headingWeight')->label('Weight')
                            ->options(ThemeOptions::HEADING_WEIGHT)->inline()->grouped()->live(),
                        ToggleButtons::make('headingTracking')->label('Letter spacing')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::HEADING_TRACKING))->inline()->grouped()->live(),
                        ToggleButtons::make('headingScale')->label('Size')
                            ->helperText('How much bigger headings are than body text.')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::HEADING_SCALE))->inline()->grouped()->live(),
                    ]),
                Section::make('Body text')
                    ->icon(Heroicon::OutlinedBars3BottomLeft)
                    ->compact()
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema([
                        ToggleButtons::make('textSize')->label('Text size')
                            ->helperText('Scales all text on the website.')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::TEXT_SIZE))->inline()->grouped()->live(),
                        ToggleButtons::make('bodyLeading')->label('Line height')
                            ->helperText('Space between lines of paragraphs.')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::BODY_LEADING))->inline()->grouped()->live(),
                    ]),
                View::make('filament.appearance.specimen')
                    ->viewData(fn () => ['theme' => $this->draft()]),
            ]);
    }

    private function shapeTab(): Tab
    {
        return Tab::make('Shape')
            ->icon(Heroicon::OutlinedSquare2Stack)
            ->schema([
                Section::make()
                    ->compact()
                    ->schema([
                        ToggleButtons::make('buttonShape')->label('Buttons')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::BUTTON_SHAPE))->inline()->grouped()->live(),
                        ToggleButtons::make('cornerStyle')->label('Cards & images')
                            ->helperText('How rounded the corners of cards, photos and panels are.')
                            ->options(array_map(fn ($o) => $o[0], ThemeOptions::CORNER_STYLE))->inline()->grouped()->live(),
                        View::make('filament.appearance.shape')
                            ->viewData(fn () => ['theme' => $this->draft()]),
                    ]),
            ]);
    }

    /* ================================================================== live preview */

    /** Any change to the form: mark the preset as custom where relevant and update the preview. */
    public function updated(string $name): void
    {
        if (! str_starts_with($name, 'data.')) {
            return;
        }

        $key = explode('.', substr($name, 5))[0];

        if (in_array($key, ThemeOptions::LOOK, true)) {
            $this->data['preset'] = 'custom';
        }

        $this->pushPreview(reload: in_array($key, [...ThemeOptions::STRUCTURAL, 'heroSlides'], true));
    }

    public function applyPreset(string $id): void
    {
        $preset = ThemeOptions::presets()[$id] ?? null;
        if (! $preset) {
            return;
        }

        $this->data = [...$this->data, ...ThemeOptions::presetLook($id), 'preset' => $id];

        $this->pushPreview(reload: false);
    }

    public function setField(string $field, string $value): void
    {
        if (! in_array($field, ['heroStyle', 'headingFont', 'bodyFont'], true)) {
            return;
        }

        $this->data[$field] = $value;

        // Each hero layout starts from its intended look (e.g. the slideshow goes full screen under a see-through header).
        if ($field === 'heroStyle') {
            $this->data = [...$this->data, ...(ThemeOptions::STYLE_DEFAULTS[$value] ?? [])];
        }

        $this->updated("data.{$field}");
    }

    public function previewPayload(): array
    {
        $draft = $this->draft();

        return ['css' => Theme::css($draft), 'fonts' => Theme::fontUrls($draft)];
    }

    private function pushPreview(bool $reload): void
    {
        $this->storeDraft();
        $this->dispatch('theme-preview', ...$this->previewPayload(), reload: $reload);
    }

    private function storeDraft(): void
    {
        Cache::put(Theme::draftKey(auth()->id()), $this->draft(), now()->addHours(6));
    }

    /** The form state as a clean theme. Unsaved uploads are skipped until publishing. */
    public function draft(): array
    {
        return Theme::sanitize($this->data);
    }

    public function isDirty(): bool
    {
        $strip = fn (array $t) => array_diff_key($t, ['preset' => true]);

        return $strip($this->draft()) != $strip($this->published);
    }

    public function warnings(): array
    {
        return Theme::warnings($this->draft());
    }

    private function paletteData(): array
    {
        $t = $this->draft();

        return [
            'theme' => $t,
            'brand' => Theme::palette('brand', $t['brand']),
            'navy' => Theme::palette('navy', $t['navy']),
            'ink' => Theme::neutralPalette($t['neutral']),
            'onBrand' => Theme::onBrand($t),
            'warnings' => Theme::warnings($t),
            'checks' => [
                ['Button text', Theme::onBrand($t), $t['brand']],
                ['Headings on white', Theme::palette('navy', $t['navy'])[900], '#FFFFFF'],
                ['Body text on white', Theme::neutralPalette($t['neutral'])[600], '#FFFFFF'],
                ['Highlight on dark', $t['gold'], Theme::palette('navy', $t['navy'])[950]],
            ],
        ];
    }

    /* ================================================================== actions */

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Publish')
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->disabled(fn () => ! $this->isDirty())
            ->requiresConfirmation(fn () => $this->warnings() !== [])
            ->modalHeading('Publish with readability warnings?')
            ->modalDescription(fn () => implode(' ', $this->warnings()).' You can still publish and adjust later.')
            ->modalSubmitActionLabel('Publish anyway')
            ->action(function () {
                $state = $this->form->getState();
                $theme = Theme::publish([...$state, 'preset' => $this->data['preset'] ?? 'custom'], auth()->user()?->name);

                $this->published = $theme;
                $this->form->fill($theme);
                $this->pushPreview(reload: true);

                Notification::make()->success()->title('Appearance published')->body('Visitors now see the new look.')->send();
            });
    }

    public function discardAction(): Action
    {
        return Action::make('discard')
            ->label('Discard changes')
            ->color('gray')
            ->disabled(fn () => ! $this->isDirty())
            ->action(function () {
                $this->form->fill($this->published);
                $this->pushPreview(reload: true);
            });
    }

    public function resetAction(): Action
    {
        return Action::make('reset')
            ->label('Original look')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->iconButton()
            ->tooltip('Original look')
            ->requiresConfirmation()
            ->modalDescription('Go back to the original BitTech red theme and Signature hero in the editor. Your slides are kept. Nothing changes on the website until you publish.')
            ->action(function () {
                $this->form->fill([...ThemeOptions::DEFAULTS, 'heroSlides' => $this->data['heroSlides'] ?? []]);
                $this->pushPreview(reload: true);
            });
    }

    /** Bring an earlier published version back into the editor. */
    public function historyAction(): Action
    {
        return Action::make('history')
            ->label('History')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->iconButton()
            ->tooltip('Earlier published versions')
            ->modalHeading('Published versions')
            ->modalDescription('Load an earlier look into the editor. Nothing changes on the website until you publish.')
            ->modalIcon(Heroicon::OutlinedClock)
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Load into editor')
            ->schema(fn () => Theme::history() === []
                ? [Callout::make('Nothing published yet')->description('Each time you publish, the version is kept here (the last '.Theme::HISTORY_SIZE.').')->info()]
                : [Radio::make('version')->hiddenLabel()->required()
                    ->options(fn () => collect(Theme::history())->map(fn ($row, $i) => Carbon::parse($row['at'])->timezone(config('app.timezone'))->format('j M Y, H:i').($i === 0 ? ' · live now' : ''))->all())
                    ->descriptions(fn () => collect(Theme::history())->map(fn ($row) => $this->describe($row))->all())])
            ->modalSubmitAction(fn ($action) => Theme::history() === [] ? false : $action)
            ->action(function (array $data) {
                $row = Theme::history()[(int) ($data['version'] ?? -1)] ?? null;
                if (! $row) {
                    return;
                }
                $this->form->fill(Theme::sanitize($row['theme']));
                $this->pushPreview(reload: true);

                Notification::make()->success()->title('Version loaded')->body('Review it in the preview, then publish.')->send();
            });
    }

    public function exportAction(): Action
    {
        return Action::make('export')
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->iconButton()
            ->tooltip('Download this look as a theme file')
            ->action(fn (): StreamedResponse => response()->streamDownload(
                fn () => print (json_encode(['bittech-theme' => 1, ...$this->draft()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)),
                'bittech-theme-'.now()->format('Y-m-d').'.json',
                ['Content-Type' => 'application/json'],
            ));
    }

    public function importAction(): Action
    {
        return Action::make('import')
            ->label('Import')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->iconButton()
            ->tooltip('Load a theme file')
            ->modalHeading('Import a theme file')
            ->modalDescription('Load a .json file made with Export. It goes into the editor first; nothing changes on the website until you publish.')
            ->modalIcon(Heroicon::OutlinedArrowUpTray)
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Load into editor')
            ->schema([
                FileUpload::make('file')->hiddenLabel()->required()
                    ->storeFiles(false)
                    ->acceptedFileTypes(['application/json', 'text/plain', '.json'])
                    ->maxSize(256),
            ])
            ->action(function (array $data, Action $action) {
                $file = $data['file'] ?? null;
                $json = $file instanceof TemporaryUploadedFile ? json_decode((string) $file->get(), true) : null;

                if (! is_array($json) || ! isset($json['bittech-theme'])) {
                    Notification::make()->danger()->title('Not a theme file')->body('Choose a .json file downloaded with Export.')->send();
                    $action->halt();
                }

                // Keep this site's own photos: they only exist on the site they were uploaded to.
                $this->form->fill(Theme::sanitize([...$json, 'heroSlides' => $this->data['heroSlides'] ?? [], 'heroPhoto' => $this->data['heroPhoto'] ?? null]));
                $this->pushPreview(reload: true);

                Notification::make()->success()->title('Theme loaded')->body('Review it in the preview, then publish.')->send();
            });
    }

    /** One line about a theme, for the history list. */
    private function describe(array $row): string
    {
        $t = Theme::sanitize($row['theme']);
        $preset = ThemeOptions::presets()[$t['preset']][0] ?? 'Custom';
        $fonts = collect([$t['headingFont'], $t['bodyFont']])->unique()->map(fn ($f) => ThemeOptions::FONTS[$f][0])->implode(' + ');

        return implode(' · ', array_filter([
            $preset, $fonts, ThemeOptions::HERO_STYLES[$t['heroStyle']][0].' hero', $row['by'] ? 'by '.$row['by'] : null,
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewWebsite')
                ->label('View website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('home'), shouldOpenInNewTab: true),
        ];
    }
}
