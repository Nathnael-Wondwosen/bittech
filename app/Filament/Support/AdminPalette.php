<?php

namespace App\Filament\Support;

use App\Support\Theme\Theme;

/**
 * Colours for dashboard charts and custom admin views. They follow the published brand colours when
 * Website → Appearance → "Use the brand colour in this admin panel" is on, like the rest of the panel.
 */
final class AdminPalette
{
    public const RED = '#E31E24';

    public const NAVY = '#1F3567';

    /** Fixed meaning colours, the same in every theme. */
    public const AMBER = '#F59E0B';

    public const BLUE = '#3B82F6';

    public const GREEN = '#16A34A';

    public const SLATE = '#94A3B8';

    public static function brand(): string
    {
        $theme = Theme::current();

        return $theme['adminBrand'] ? $theme['brand'] : self::RED;
    }

    /** @return array<int, string> shade => hex */
    public static function navy(): array
    {
        $theme = Theme::current();

        return Theme::palette('navy', $theme['adminBrand'] ? $theme['navy'] : '#182A55');
    }

    /** Hex colour with transparency, for chart fills. */
    public static function alpha(string $hex, float $opacity): string
    {
        return sprintf('rgba(%d, %d, %d, %s)', hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $opacity);
    }

    /** A spread of distinct colours for category charts, starting with the brand colours. */
    public static function series(int $count): array
    {
        $base = [self::brand(), self::navy()[800], self::AMBER, '#0EA5E9', self::GREEN, '#8B5CF6', '#EC4899', '#14B8A6', self::SLATE];

        return array_map(fn ($i) => $base[$i % count($base)], range(0, max(0, $count - 1)));
    }
}
