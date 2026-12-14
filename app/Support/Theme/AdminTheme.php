<?php

namespace App\Support\Theme;

use Filament\Support\Colors\Color;

/**
 * The admin panel's look, taken from the published Appearance theme.
 *
 * With Website → Appearance → "Match the website theme in this admin panel" on (the default), the panel uses the
 * site's brand colour, dark colour (sidebar), grey tone, fonts and corner style. Off, it keeps the original
 * BitTech red and navy. Every value comes from Theme::sanitize(), so it is safe to print into CSS.
 */
final class AdminTheme
{
    public const DEFAULT_BRAND = '#E31E24';

    public const DEFAULT_NAVY = '#182A55';

    public const DEFAULT_FONT = 'plus-jakarta-sans';

    public static function follows(): bool
    {
        return (bool) Theme::current()['adminBrand'];
    }

    public static function brand(): string
    {
        return self::follows() ? Theme::current()['brand'] : self::DEFAULT_BRAND;
    }

    /** @return array<int, string> shade => hex; 900 is the theme's dark colour, 950 the sidebar. */
    public static function navy(): array
    {
        return Theme::palette('navy', self::follows() ? Theme::current()['navy'] : self::DEFAULT_NAVY);
    }

    /** Colours for Filament's ->colors(). */
    public static function filamentColors(): array
    {
        return [
            'primary' => Color::hex(self::brand()),
            'info' => Color::hex(self::navy()[800]),
            'gray' => self::follows() ? Theme::neutralPalette(Theme::current()['neutral']) : Color::Slate,
        ];
    }

    /** Font ids (ThemeOptions::FONTS keys) for body text and headings. */
    public static function fonts(): array
    {
        $t = Theme::current();

        return self::follows()
            ? ['body' => $t['bodyFont'], 'heading' => $t['headingFont']]
            : ['body' => self::DEFAULT_FONT, 'heading' => self::DEFAULT_FONT];
    }

    /** CSS family name of the body font, for Filament's ->font(). */
    public static function bodyFamily(): string
    {
        return ThemeOptions::FONTS[self::fonts()['body']][1];
    }

    /** Vite entries for fonts not already bundled in the admin theme stylesheet. */
    public static function fontEntries(): array
    {
        return collect(self::fonts())
            ->unique()
            ->reject(fn ($id) => in_array($id, ThemeOptions::BUILT_IN_FONTS, true))
            ->map(fn ($id) => "resources/css/fonts/{$id}.css")
            ->values()
            ->all();
    }

    /** CSS variables read by resources/css/filament/admin/theme.css. */
    public static function css(): string
    {
        $navy = self::navy();
        $brand = Theme::palette('brand', self::brand());
        $vars = [];

        // Tailwind utilities in our own admin views (bg-navy-900, text-brand-600 …) follow the theme too.
        foreach ($navy as $step => $hex) {
            $vars["--color-navy-{$step}"] = $hex;
        }
        foreach ($brand as $step => $hex) {
            $vars["--color-brand-{$step}"] = $hex;
        }

        $vars['--admin-sidebar-bg'] = $navy[950];
        $vars['--admin-sidebar-bg-2'] = Theme::mix($navy[950], $navy[900], .55);
        $vars['--admin-sidebar-accent'] = $brand[500];
        $vars['--admin-on-brand'] = self::follows() ? Theme::onBrand(Theme::current()) : '#FFFFFF';
        $vars['--admin-heading-font'] = ThemeOptions::fontStack(self::fonts()['heading']);

        $corner = self::follows() ? Theme::current()['cornerStyle'] : 'rounded';
        $vars['--admin-radius'] = round(1.0 * ThemeOptions::CORNER_STYLE[$corner][1], 3).'rem';
        $vars['--admin-radius-sm'] = round(0.625 * ThemeOptions::CORNER_STYLE[$corner][1], 3).'rem';

        return ':root{'.implode(';', array_map(fn ($k, $v) => "{$k}:{$v}", array_keys($vars), $vars)).'}';
    }
}
