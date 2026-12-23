<?php

namespace App\Support\Theme;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

/**
 * Turns the Appearance settings into CSS variables for the public site.
 *
 * Tailwind 4 utilities read theme variables (bg-brand-600 → var(--color-brand-600)), so overriding
 * those variables in a <style> tag re-colours, re-fonts and re-shapes the whole site without a rebuild.
 * Every value is whitelisted in sanitize(), so nothing an admin types can inject CSS.
 */
final class Theme
{
    public const SETTING_KEY = 'theme';

    /** Recently published versions, newest first (Appearance → History). */
    public const HISTORY_KEY = 'theme_history';

    public const HISTORY_SIZE = 10;

    private const HEX = '/^#[0-9a-f]{6}$/i';

    private const STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    /** The hand-tuned original palettes, used verbatim while the default colours are selected. */
    private const EXACT = [
        'brand' => ['#E31E24' => ['#FFF1F1', '#FFE0E0', '#FFC6C7', '#FF9EA0', '#FB6468', '#F2363B', '#E31E24', '#BF151B', '#9E161B', '#83191D', '#470709']],
        'navy' => ['#182A55' => ['#F1F5FB', '#E2E9F6', '#C6D3EC', '#9DB2DC', '#6D89C6', '#4B69AF', '#3A5393', '#2C4580', '#1F3567', '#182A55', '#0F1B38']],
    ];

    /** Shade => [towards white (+) or black (-), amount]. Brand colour is shade 600, the dark surface colour shade 900. */
    private const SCALES = [
        'brand' => [50 => .93, 100 => .86, 200 => .74, 300 => .56, 400 => .34, 500 => .15, 600 => 0, 700 => -.16, 800 => -.30, 900 => -.42, 950 => -.66],
        'navy' => [50 => .95, 100 => .89, 200 => .77, 300 => .62, 400 => .46, 500 => .33, 600 => .22, 700 => .14, 800 => .07, 900 => 0, 950 => -.35],
    ];

    private static ?array $current = null;

    private static bool $previewing = false;

    /* ================================================================== reading */

    /** The theme for this request: the published one, or the admin's unpublished draft inside the live preview. */
    public static function current(): array
    {
        if (self::$current !== null) {
            return self::$current;
        }

        $theme = Setting::get(self::SETTING_KEY);

        if (request()->query('theme-preview') && ($user = auth()->user()) instanceof User && $user->isAdmin()) {
            self::$previewing = true;
            $theme = Cache::get(self::draftKey($user->getKey()), $theme);
        }

        return self::$current = self::sanitize($theme);
    }

    public static function isPreview(): bool
    {
        self::current();

        return self::$previewing;
    }

    public static function get(string $key): mixed
    {
        return self::current()[$key] ?? ThemeOptions::DEFAULTS[$key] ?? null;
    }

    public static function draftKey(int|string $userId): string
    {
        return "theme.draft.{$userId}";
    }

    /** Forget the per-request memo (after publishing, and in tests). */
    public static function flush(): void
    {
        self::$current = null;
        self::$previewing = false;
    }

    /* ================================================================== sanitising */

    /** Drops anything not on the whitelist and fills in defaults. */
    public static function sanitize(mixed $input): array
    {
        $in = is_array($input) ? $input : [];
        $d = ThemeOptions::DEFAULTS;

        $color = fn (string $k) => is_string($in[$k] ?? null) && preg_match(self::HEX, $in[$k]) ? strtoupper($in[$k]) : $d[$k];
        $pick = fn (string $k, array $allowed) => in_array($in[$k] ?? null, $allowed, true) ? $in[$k] : $d[$k];
        $bool = fn (string $k) => array_key_exists($k, $in) ? filter_var($in[$k], FILTER_VALIDATE_BOOLEAN) : $d[$k];
        $int = fn (string $k, int $min, int $max) => is_numeric($in[$k] ?? null) ? max($min, min($max, (int) $in[$k])) : $d[$k];

        return [
            'preset' => is_string($in['preset'] ?? null) && (isset(ThemeOptions::presets()[$in['preset']]) || $in['preset'] === 'custom') ? $in['preset'] : $d['preset'],
            'brand' => $color('brand'),
            'navy' => $color('navy'),
            'gold' => $color('gold'),
            'neutral' => $pick('neutral', array_keys(ThemeOptions::NEUTRALS)),
            'headingFont' => $pick('headingFont', ThemeOptions::HEADING_FONTS),
            'bodyFont' => $pick('bodyFont', ThemeOptions::BODY_FONTS),
            'headingWeight' => in_array((int) ($in['headingWeight'] ?? 0), array_keys(ThemeOptions::HEADING_WEIGHT), true) ? (int) $in['headingWeight'] : $d['headingWeight'],
            'headingTracking' => $pick('headingTracking', array_keys(ThemeOptions::HEADING_TRACKING)),
            'textSize' => $pick('textSize', array_keys(ThemeOptions::TEXT_SIZE)),
            'headingScale' => $pick('headingScale', array_keys(ThemeOptions::HEADING_SCALE)),
            'bodyLeading' => $pick('bodyLeading', array_keys(ThemeOptions::BODY_LEADING)),
            'buttonShape' => $pick('buttonShape', array_keys(ThemeOptions::BUTTON_SHAPE)),
            'cornerStyle' => $pick('cornerStyle', array_keys(ThemeOptions::CORNER_STYLE)),
            'heroStyle' => $pick('heroStyle', array_keys(ThemeOptions::HERO_STYLES)),
            'heroHeight' => $pick('heroHeight', array_keys(ThemeOptions::HERO_HEIGHT)),
            'heroAlign' => $pick('heroAlign', array_keys(ThemeOptions::HERO_ALIGN)),
            'heroOverlay' => $int('heroOverlay', 0, 100),
            'heroMotion' => $bool('heroMotion'),
            'heroInterval' => $int('heroInterval', 4, 15),
            'heroChips' => $bool('heroChips'),
            'heroSearch' => $bool('heroSearch'),
            'heroCurve' => $bool('heroCurve'),
            'heroSocial' => $bool('heroSocial'),
            'heroHeader' => $pick('heroHeader', array_keys(ThemeOptions::HERO_HEADER)),
            'heroFigures' => $bool('heroFigures'),
            'heroFigureList' => self::sanitizeFigures($in['heroFigureList'] ?? []),
            'heroPhoto' => self::sanitizeImage($in['heroPhoto'] ?? null),
            'heroSlides' => self::sanitizeSlides($in['heroSlides'] ?? []),
            'adminBrand' => $bool('adminBrand'),
        ];
    }

    /** @return list<array{image: ?string, eyebrow: string, title: string, accent: string, text: string}> */
    private static function sanitizeSlides(mixed $slides): array
    {
        if (! is_array($slides)) {
            return [];
        }

        $text = fn ($v, int $max) => is_string($v) ? mb_substr(trim(strip_tags($v)), 0, $max) : '';
        $out = [];

        foreach (array_values($slides) as $slide) {
            if (! is_array($slide)) {
                continue;
            }
            $image = self::sanitizeImage($slide['image'] ?? null);

            $row = [
                'image' => $image,
                'eyebrow' => $text($slide['eyebrow'] ?? null, 60),
                'title' => $text($slide['title'] ?? null, 80),
                'accent' => $text($slide['accent'] ?? null, 60),
                'text' => $text($slide['text'] ?? null, 240),
                'note' => $text($slide['note'] ?? null, 80),
            ];

            if ($row['image'] || $row['title']) {
                $out[] = $row;
            }
            if (count($out) === 6) {
                break;
            }
        }

        return $out;
    }

    /** Uploaded images only: a stored path inside the site/ folder of the public disk. */
    private static function sanitizeImage(mixed $image): ?string
    {
        $image = is_array($image) ? (array_values($image)[0] ?? null) : $image;

        return is_string($image) && preg_match('#^site/[\w\-./]+$#', $image) && ! str_contains($image, '..') ? $image : null;
    }

    /** Background of the photo layouts: the admin's own upload, or the built-in car photo. */
    public static function heroPhotoUrl(?array $theme = null): string
    {
        return self::heroPhoto($theme)['url'];
    }

    /**
     * The admin's own hero photo when there is one, else the given built-in photo.
     *
     * @return array{url: string, srcset: ?string, sizes: ?string, own: bool}
     */
    public static function heroPhoto(?array $theme = null, string $builtIn = ThemeOptions::DEFAULT_HERO_PHOTO): array
    {
        $t = self::sanitize($theme ?? self::current());

        return $t['heroPhoto'] && Storage::disk('public')->exists($t['heroPhoto'])
            ? ['url' => Storage::disk('public')->url($t['heroPhoto']), 'srcset' => null, 'sizes' => null, 'own' => true]
            : [...self::builtInPhoto($builtIn), 'own' => false];
    }

    /**
     * A built-in hero photo in all its sizes, for <img srcset> on a full-bleed, object-cover background.
     *
     * @return array{url: string, srcset: string, sizes: string}
     */
    public static function builtInPhoto(string $name): array
    {
        $name = isset(ThemeOptions::HERO_PHOTOS[$name]) ? $name : ThemeOptions::DEFAULT_HERO_PHOTO;
        ['widths' => $widths, 'ratio' => $ratio] = ThemeOptions::HERO_PHOTOS[$name];
        $url = fn (int $w) => asset("images/hero/{$name}-{$w}.webp");
        $vh = (int) round($ratio * 100);

        return [
            'url' => $url(end($widths)),
            'srcset' => implode(', ', array_map(fn (int $w) => $url($w)." {$w}w", $widths)),
            // On screens narrower than the photo it fills the height, so it is drawn wider than the screen.
            'sizes' => "(max-aspect-ratio: {$vh}/100) {$vh}vh, 100vw",
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private static function sanitizeFigures(mixed $figures): array
    {
        if (! is_array($figures)) {
            return [];
        }

        $text = fn ($v, int $max) => is_string($v) || is_numeric($v) ? mb_substr(trim(strip_tags((string) $v)), 0, $max) : '';

        return collect(array_values($figures))
            ->filter(fn ($f) => is_array($f))
            ->map(fn ($f) => ['value' => $text($f['value'] ?? null, 16), 'label' => $text($f['label'] ?? null, 48)])
            ->filter(fn ($f) => $f['value'] !== '' && $f['label'] !== '')
            ->take(4)
            ->values()
            ->all();
    }

    /** Whether the homepage header floats, see-through, over the hero photo. */
    public static function headerOverHero(?array $theme = null): bool
    {
        $t = self::sanitize($theme ?? self::current());

        return $t['heroHeader'] === 'over' && in_array($t['heroStyle'], ThemeOptions::HEADER_OVER_STYLES, true);
    }

    /** CSS min-height of the hero, counting the header when it sits on top of the hero. */
    public static function heroMinHeight(?array $theme = null): string
    {
        $t = self::sanitize($theme ?? self::current());
        $height = ThemeOptions::HERO_HEIGHT[$t['heroHeight']][1];

        if (! self::headerOverHero($t)) {
            return $height;
        }

        return $t['heroHeight'] === 'full' ? '100svh' : 'calc('.$height.' + '.ThemeOptions::HEADER_HEIGHT.')';
    }

    /** The key figures under the hero: the admin's own, or facts taken from the site itself. */
    public static function figures(?array $theme = null): array
    {
        $t = self::sanitize($theme ?? self::current());

        if ($t['heroFigureList'] !== []) {
            return $t['heroFigureList'];
        }

        $sectors = \App\Models\Service::query()->where('is_active', true)->count();
        $fleet = \App\Models\Vehicle::published()->forRent()->count();

        return array_values(array_filter([
            $sectors ? ['value' => (string) $sectors, 'label' => 'Business sectors under one company'] : null,
            ['value' => (string) count(\App\Support\CompanyProfile::METHOD), 'label' => 'Steps from discovery to long-term support'],
            $fleet ? ['value' => (string) $fleet, 'label' => 'Vehicles ready to rent'] : null,
        ]));
    }

    /* ================================================================== history */

    /** Publish a theme and remember it, so an earlier look can be brought back. */
    public static function publish(array $theme, ?string $by = null): array
    {
        $theme = self::sanitize($theme);

        Setting::put(self::SETTING_KEY, $theme);
        Setting::put(self::HISTORY_KEY, array_slice([
            ['at' => now()->toIso8601String(), 'by' => $by, 'theme' => $theme],
            ...self::history(),
        ], 0, self::HISTORY_SIZE));

        self::flush();

        return $theme;
    }

    /** @return list<array{at: string, by: ?string, theme: array}> newest first */
    public static function history(): array
    {
        $rows = Setting::get(self::HISTORY_KEY);

        return array_values(array_filter(
            is_array($rows) ? $rows : [],
            fn ($row) => is_array($row) && is_string($row['at'] ?? null) && is_array($row['theme'] ?? null),
        ));
    }

    /* ================================================================== colours */

    /** @return array<int, string> shade => hex */
    public static function palette(string $group, string $hex): array
    {
        $hex = strtoupper($hex);

        if (isset(self::EXACT[$group][$hex])) {
            return array_combine(self::STEPS, self::EXACT[$group][$hex]);
        }

        $out = [];
        foreach (self::SCALES[$group] as $step => $amount) {
            $out[$step] = $amount >= 0 ? self::mix($hex, '#FFFFFF', $amount) : self::mix($hex, '#000000', -$amount);
        }

        return $out;
    }

    /** @return array<int, string> */
    public static function neutralPalette(string $neutral): array
    {
        return array_combine(self::STEPS, (ThemeOptions::NEUTRALS[$neutral] ?? ThemeOptions::NEUTRALS['ink'])[2]);
    }

    public static function mix(string $a, string $b, float $t): string
    {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);

        return sprintf('#%02X%02X%02X', round($r1 + ($r2 - $r1) * $t), round($g1 + ($g2 - $g1) * $t), round($b1 + ($b2 - $b1) * $t));
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    public static function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            [$r, $g, $b] = array_map(function (int $v) {
                $c = $v / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            }, self::rgb($hex));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };

        [$hi, $lo] = [max($lum($a), $lum($b)), min($lum($a), $lum($b))];

        return round(($hi + 0.05) / ($lo + 0.05), 2);
    }

    /** Text colour for buttons and badges filled with the brand colour. */
    public static function onBrand(array $t): string
    {
        $dark = self::palette('navy', $t['navy'])[950];

        return self::contrast('#FFFFFF', $t['brand']) >= 4.5 || self::contrast('#FFFFFF', $t['brand']) >= self::contrast($dark, $t['brand'])
            ? '#FFFFFF' : $dark;
    }

    /** Readability problems shown in the Appearance editor. */
    public static function warnings(array $t): array
    {
        $t = self::sanitize($t);
        $navy = self::palette('navy', $t['navy']);
        $ink = self::neutralPalette($t['neutral']);
        $warnings = [];

        $check = function (string $fg, string $bg, float $min, string $message) use (&$warnings) {
            $ratio = self::contrast($fg, $bg);
            if ($ratio < $min) {
                $warnings[] = sprintf('%s (contrast %.1f:1, needs %.1f:1).', $message, $ratio, $min);
            }
        };

        $check(self::onBrand($t), $t['brand'], 4.5, 'Button text is hard to read on the brand colour');
        $check($t['brand'], '#FFFFFF', 3.0, 'The brand colour is too light for links and icons on white');
        $check($navy[900], '#FFFFFF', 4.5, 'Headings are hard to read: the dark colour is too light');
        $check('#FFFFFF', $navy[950], 7.0, 'White text on the hero and dark sections is hard to read');
        $check($t['gold'], $navy[950], 4.5, 'The highlight colour does not stand out on dark backgrounds');
        $check($ink[600], '#FFFFFF', 4.5, 'Body text is hard to read on white');

        return $warnings;
    }

    /* ================================================================== output */

    /** CSS variables for the theme. Only values that differ from the built-in design are printed. */
    public static function css(?array $theme = null): string
    {
        $t = self::sanitize($theme ?? self::current());
        $d = ThemeOptions::DEFAULTS;
        $vars = [];

        foreach (['brand', 'navy'] as $group) {
            if ($t[$group] !== $d[$group]) {
                foreach (self::palette($group, $t[$group]) as $step => $hex) {
                    $vars["--color-{$group}-{$step}"] = $hex;
                }
            }
        }
        if ($t['gold'] !== $d['gold']) {
            $vars['--color-gold-300'] = $t['gold'];
            $vars['--color-gold-400'] = self::mix($t['gold'], '#000000', .1);
        }
        if ($t['neutral'] !== $d['neutral']) {
            foreach (self::neutralPalette($t['neutral']) as $step => $hex) {
                $vars["--color-ink-{$step}"] = $hex;
            }
        }
        $vars['--color-on-brand'] = self::onBrand($t);

        if ($t['bodyFont'] !== $d['bodyFont']) {
            $vars['--font-sans'] = ThemeOptions::fontStack($t['bodyFont']);
        }
        if ($t['headingFont'] !== $d['headingFont'] || $t['bodyFont'] !== $d['bodyFont']) {
            $vars['--font-heading'] = ThemeOptions::fontStack($t['headingFont']);
        }
        if ($t['headingWeight'] !== $d['headingWeight']) {
            $vars['--font-weight-extrabold'] = (string) $t['headingWeight'];
            $vars['--font-weight-black'] = (string) max(800, $t['headingWeight']);
        }
        if ($t['headingTracking'] !== $d['headingTracking']) {
            [, $tight, $tighter] = ThemeOptions::HEADING_TRACKING[$t['headingTracking']];
            $vars['--tracking-tight'] = $tight;
            $vars['--tracking-tighter'] = $tighter;
        }
        if ($t['buttonShape'] !== $d['buttonShape']) {
            $vars['--btn-radius'] = ThemeOptions::BUTTON_SHAPE[$t['buttonShape']][1];
        }
        if ($t['cornerStyle'] !== $d['cornerStyle']) {
            $k = ThemeOptions::CORNER_STYLE[$t['cornerStyle']][1];
            foreach (['lg' => .5, 'xl' => .75, '2xl' => 1, '3xl' => 1.5, '4xl' => 2] as $size => $rem) {
                $vars["--radius-{$size}"] = round($rem * $k, 3).'rem';
            }
        }

        if ($t['headingScale'] !== $d['headingScale']) {
            $k = ThemeOptions::HEADING_SCALE[$t['headingScale']][1];
            foreach (ThemeOptions::HEADING_SIZES as $size => $rem) {
                $vars["--text-{$size}"] = round($rem * $k, 3).'rem';
            }
        }
        if ($t['bodyLeading'] !== $d['bodyLeading']) {
            [, $sm, $base, $relaxed] = ThemeOptions::BODY_LEADING[$t['bodyLeading']];
            $vars['--text-sm--line-height'] = $sm;
            $vars['--text-base--line-height'] = $base;
            $vars['--leading-relaxed'] = $relaxed;
        }

        $css = ':root{'.implode(';', array_map(fn ($k, $v) => "{$k}:{$v}", array_keys($vars), $vars)).'}';

        if ($t['textSize'] !== $d['textSize']) {
            $css .= 'html{font-size:'.ThemeOptions::TEXT_SIZE[$t['textSize']][1].'}';
        }

        return $css;
    }

    /** Vite entry points for the fonts the theme uses (Plus Jakarta Sans is already in app.css). */
    public static function fontEntries(?array $theme = null): array
    {
        $t = self::sanitize($theme ?? self::current());

        return collect([$t['headingFont'], $t['bodyFont']])
            ->unique()
            ->reject(fn ($id) => in_array($id, ThemeOptions::BUILT_IN_FONTS, true))
            ->map(fn ($id) => "resources/css/fonts/{$id}.css")
            ->values()
            ->all();
    }

    /** Stylesheet URLs for those fonts (sent to the live preview so it can load a new font without reloading). */
    public static function fontUrls(?array $theme = null): array
    {
        return array_map(fn ($entry) => Vite::asset($entry), self::fontEntries($theme));
    }

    /** Hero slides with defaults filled in, ready for the templates. */
    public static function slides(?array $theme = null): array
    {
        $t = self::sanitize($theme ?? self::current());
        // Photo layouts have their own background: the Signature layout's hero image is a cut-out car.
        $hero = self::heroPhoto($t, ThemeOptions::SLIDESHOW_PHOTO);
        $heroFocus = $hero['own'] ? null : '80% 55%';

        $slides = array_map(fn (array $s) => [
            ...$s,
            'url' => $s['image'] && Storage::disk('public')->exists($s['image']) ? Storage::disk('public')->url($s['image']) : null,
        ], $t['heroSlides']);

        if ($slides === []) {
            $photo = fn (string $path, string $focus = 'center') => [
                'url' => asset("images/{$path}.jpg"),
                // Full-screen photos: never under 1200px, or a tall phone screen would show them blurred.
                'srcset' => photo_srcset("images/{$path}.jpg", 1200),
                'sizes' => '(max-width: 640px) 400px, 100vw',
                'focus' => $focus,
            ];
            $slides = [
                // The opening slide gives way to the admin's own hero photo when there is one.
                ['eyebrow' => 'One company, four sectors', 'note' => 'Addis Ababa, Ethiopia', 'title' => (string) setting('hero_title'), 'accent' => (string) setting('hero_script', ''), 'text' => (string) setting('hero_subtitle', ''), ...($hero['own'] ? [] : $photo('slides/addis-sunset-crane', '65% center'))],
                ['eyebrow' => 'Industry plant', 'note' => 'Machinery and automation', 'title' => 'Machinery that keeps', 'accent' => 'industry moving', 'text' => 'Machinery procurement and installation, plant operations and maintenance, automation and workflow optimization.', ...$photo('slides/cement-plant-night', '75% center')],
                ['eyebrow' => 'Investment', 'note' => 'Advisory and licensing', 'title' => 'Invest in Ethiopia with', 'accent' => 'confidence', 'text' => 'Market entry and feasibility studies, regulatory navigation and licensing, joint-venture structuring.', ...$photo('services/investment-consultancy')],
                ['eyebrow' => 'Car rent & sales', 'note' => 'Rental, leasing and sales', 'title' => 'Vehicles for every', 'accent' => 'mission', 'text' => 'Corporate car rental, vehicle import and sales, fleet leasing and scheduled maintenance.', ...$photo('services/car-rent-sales')],
                ['eyebrow' => 'Import & logistics', 'note' => 'Supply chain and customs', 'title' => 'From global suppliers to', 'accent' => 'your door', 'text' => 'Supply chain management, capital goods and equipment import, customs clearance and distribution.', ...$photo('slides/djibouti-port', '70% center')],
            ];
        }

        // A slide without its own photo borrows the main hero photo.
        return array_map(fn ($s) => ($s['url'] ?? null)
            ? [...$s, 'srcset' => $s['srcset'] ?? null, 'sizes' => $s['sizes'] ?? null, 'focus' => $s['focus'] ?? null]
            : [...$s, 'url' => $hero['url'], 'srcset' => $hero['srcset'], 'sizes' => $hero['sizes'], 'focus' => $heroFocus], $slides);
    }
}
