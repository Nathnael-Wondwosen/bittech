<?php

namespace App\Support\Theme;

/**
 * Everything an admin can choose under Website → Appearance.
 * Only values listed here are ever stored or printed (see Theme::sanitize()).
 */
final class ThemeOptions
{
    /** id => [label, CSS family, short description, serif?] — all self-hosted (resources/css/fonts). */
    public const FONTS = [
        'plus-jakarta-sans' => ['Plus Jakarta Sans', 'Plus Jakarta Sans Variable', 'Modern sans', false],
        'inter' => ['Inter', 'Inter Variable', 'Neutral sans', false],
        'manrope' => ['Manrope', 'Manrope Variable', 'Geometric sans', false],
        'outfit' => ['Outfit', 'Outfit Variable', 'Rounded geometric', false],
        'sora' => ['Sora', 'Sora Variable', 'Tech sans', false],
        'dm-sans' => ['DM Sans', 'DM Sans Variable', 'Friendly sans', false],
        'montserrat' => ['Montserrat', 'Montserrat Variable', 'Bold & wide', false],
        'urbanist' => ['Urbanist', 'Urbanist Variable', 'Clean & airy', false],
        'space-grotesk' => ['Space Grotesk', 'Space Grotesk Variable', 'Technical', false],
        'lexend' => ['Lexend', 'Lexend Variable', 'Very readable', false],
        'playfair-display' => ['Playfair Display', 'Playfair Display Variable', 'Luxury serif', true],
        'fraunces' => ['Fraunces', 'Fraunces Variable', 'Warm serif', true],
    ];

    public const HEADING_FONTS = ['plus-jakarta-sans', 'manrope', 'outfit', 'sora', 'montserrat', 'urbanist', 'space-grotesk', 'inter', 'playfair-display', 'fraunces'];

    public const BODY_FONTS = ['plus-jakarta-sans', 'inter', 'dm-sans', 'manrope', 'lexend', 'urbanist', 'outfit'];

    /** Fonts bundled into app.css already (no extra stylesheet needed). */
    public const BUILT_IN_FONTS = ['plus-jakarta-sans'];

    public const HEADING_WEIGHT = [600 => 'Medium', 700 => 'Bold', 800 => 'Extra bold', 900 => 'Black'];

    /** [label, multiplier for the large text sizes headings use] */
    public const HEADING_SCALE = ['subtle' => ['Subtle', 0.88], 'standard' => ['Standard', 1.0], 'dramatic' => ['Dramatic', 1.12]];

    /** Tailwind's own sizes (rem) for the steps headings use; HEADING_SCALE multiplies these. */
    public const HEADING_SIZES = ['2xl' => 1.5, '3xl' => 1.875, '4xl' => 2.25, '5xl' => 3.0, '6xl' => 3.75, '7xl' => 4.5];

    /** [label, text-sm line height, text-base line height, leading-relaxed] */
    public const BODY_LEADING = [
        'snug' => ['Snug', '1.35', '1.45', '1.55'],
        'standard' => ['Standard', '1.4286', '1.5', '1.625'],
        'airy' => ['Airy', '1.6', '1.7', '1.85'],
    ];

    public const TEXT_SIZE = ['compact' => ['Compact', '93.75%'], 'standard' => ['Standard', '100%'], 'large' => ['Large', '106.25%']];

    /** [label, tracking-tight, tracking-tighter] */
    public const HEADING_TRACKING = ['tight' => ['Tight', '-0.025em', '-0.04em'], 'normal' => ['Normal', '-0.01em', '-0.02em'], 'relaxed' => ['Open', '0em', '-0.005em']];

    public const BUTTON_SHAPE = ['pill' => ['Pill', '9999px'], 'rounded' => ['Rounded', '0.75rem'], 'square' => ['Square', '0.3rem']];

    /** Scales every rounded corner on the site (cards, images, panels). */
    public const CORNER_STYLE = ['rounded' => ['Rounded', 1.0], 'soft' => ['Soft', 0.6], 'sharp' => ['Sharp', 0.25]];

    /** Grey families for text, borders and soft backgrounds. "ink" is BitTech's own navy-tinted grey. */
    public const NEUTRALS = [
        'ink' => ['Navy tint', '#52658C', ['#F4F6FB', '#E8ECF5', '#CDD5E6', '#A3B0CB', '#7385A9', '#52658C', '#3F5073', '#33415E', '#1F2943', '#121A30', '#0A1022']],
        'slate' => ['Cool', '#64748B', ['#F8FAFC', '#F1F5F9', '#E2E8F0', '#CBD5E1', '#94A3B8', '#64748B', '#475569', '#334155', '#1E293B', '#0F172A', '#020617']],
        'gray' => ['Neutral', '#6B7280', ['#F9FAFB', '#F3F4F6', '#E5E7EB', '#D1D5DB', '#9CA3AF', '#6B7280', '#4B5563', '#374151', '#1F2937', '#111827', '#030712']],
        'stone' => ['Warm', '#78716C', ['#FAFAF9', '#F5F5F4', '#E7E5E4', '#D6D3D1', '#A8A29E', '#78716C', '#57534E', '#44403C', '#292524', '#1C1917', '#0C0A09']],
        'zinc' => ['Soft', '#71717A', ['#FAFAFA', '#F4F4F5', '#E4E4E7', '#D4D4D8', '#A1A1AA', '#71717A', '#52525B', '#3F3F46', '#27272A', '#18181B', '#09090B']],
    ];

    /* ------------------------------------------------------------------ Homepage hero */

    /** id => [label, description] */
    public const HERO_STYLES = [
        'classic' => ['Signature', 'The original BitTech banner: navy sweep, featured car and a curved edge.'],
        'slideshow' => ['Cinematic slideshow', 'Full-screen photos under a see-through header, numbered steps and a key-figures strip.'],
        'split' => ['Split with photo card', 'Light layout: message on the left, framed photo card on the right.'],
        'centered' => ['Search first', 'Centred headline over a photo with the availability search built in.'],
    ];

    /** [label, min-height CSS] */
    public const HERO_HEIGHT = ['compact' => ['Compact', '520px'], 'standard' => ['Standard', '640px'], 'full' => ['Full screen', 'calc(100svh - 76px)']];

    public const HERO_ALIGN = ['left' => 'Left', 'center' => 'Centre'];

    /** Where the site header sits on the homepage. "over" only applies to the photo layouts below. */
    public const HERO_HEADER = ['solid' => 'White bar above', 'over' => 'See-through, over the photo'];

    public const HEADER_OVER_STYLES = ['slideshow', 'centered'];

    /**
     * Built-in hero photos, served as public/images/hero/{name}-{width}.webp in these widths (largest last),
     * with their width / height ratio. Photos from Pexels (free to use, https://www.pexels.com/license/):
     * - dusk: https://www.pexels.com/photo/36651926/ (mirrored, widened on the left, badge and number plate removed)
     * - drive: Quentin Martinez, https://www.pexels.com/photo/33576899/
     * - 4x4: Floating Rabbit, https://www.pexels.com/photo/19955398/ (cropped, number plate blurred)
     * - airport: the site's own journey/bole-airport.jpg
     */
    public const HERO_PHOTOS = [
        'dusk' => ['widths' => [1440, 2160], 'ratio' => 2.11],
        'drive' => ['widths' => [1280, 1920], 'ratio' => 1.78],
        '4x4' => ['widths' => [1280, 1920], 'ratio' => 1.78],
        'airport' => ['widths' => [960, 1400], 'ratio' => 1.6],
    ];

    /** Background of the "Search first" layout until an admin uploads their own (a key of HERO_PHOTOS). */
    public const DEFAULT_HERO_PHOTO = 'drive';

    /** Opening slide of the cinematic slideshow until an admin uploads their own photo. */
    public const SLIDESHOW_PHOTO = 'dusk';

    /** Height of the site header (keep in step with partials/header.blade.php). */
    public const HEADER_HEIGHT = '76px';

    /** Settings applied when a layout is picked, so each one starts from its intended look. */
    public const STYLE_DEFAULTS = [
        'slideshow' => ['heroHeight' => 'full', 'heroHeader' => 'over', 'heroFigures' => true, 'heroAlign' => 'left'],
        'centered' => ['heroHeader' => 'over'],
        'split' => ['heroHeader' => 'solid'],
        'classic' => ['heroHeader' => 'solid'],
    ];

    public const DEFAULTS = [
        'preset' => 'bittech',
        'brand' => '#E31E24',
        'navy' => '#182A55',
        'gold' => '#F8D77A',
        'neutral' => 'ink',
        'headingFont' => 'plus-jakarta-sans',
        'bodyFont' => 'plus-jakarta-sans',
        'headingWeight' => 800,
        'headingTracking' => 'tight',
        'textSize' => 'standard',
        'headingScale' => 'standard',
        'bodyLeading' => 'standard',
        'buttonShape' => 'pill',
        'cornerStyle' => 'rounded',
        'heroStyle' => 'classic',
        'heroHeight' => 'standard',
        'heroAlign' => 'left',
        'heroOverlay' => 80,
        'heroMotion' => true,
        'heroInterval' => 7,
        'heroChips' => true,
        'heroSearch' => false,
        'heroCurve' => true,
        'heroSocial' => true,
        'heroHeader' => 'solid',
        'heroPhoto' => null,
        'heroFigures' => false,
        'adminBrand' => true,
    ];

    /** Look settings an admin can change; changing one turns the preset into "Custom". */
    public const LOOK = [
        'brand', 'navy', 'gold', 'neutral', 'headingFont', 'bodyFont', 'headingWeight', 'headingTracking',
        'textSize', 'headingScale', 'bodyLeading', 'buttonShape', 'cornerStyle',
    ];

    /** Keys that change the page structure (the live preview reloads instead of swapping colours). */
    public const STRUCTURAL = ['heroStyle', 'heroHeight', 'heroAlign', 'heroOverlay', 'heroMotion', 'heroInterval', 'heroChips', 'heroSearch', 'heroCurve', 'heroSocial', 'heroHeader', 'heroFigures', 'heroFigureList', 'heroPhoto'];

    /** Curated starting points. Presets change colours, fonts and shape but keep the hero settings. */
    public static function presets(): array
    {
        return [
            'bittech' => ['BitTech Red', 'The original brand look', []],
            // The two below take their colours from the Bit Tech Business logo: blue #0A5173, orange #F06815.
            'logo-blue' => ['Logo Blue', 'Blue with orange accents', [
                'brand' => '#0A5173', 'navy' => '#082638', 'gold' => '#F58A3D', 'neutral' => 'slate',
            ]],
            'logo-orange' => ['Logo Orange', 'Orange with deep blue', [
                'brand' => '#F06815', 'navy' => '#0B2E45', 'gold' => '#F6A04D', 'neutral' => 'slate',
            ]],
            'executive-blue' => ['Executive Blue', 'Trustworthy, corporate', [
                'brand' => '#2563EB', 'navy' => '#0B162C', 'gold' => '#67E8F9', 'neutral' => 'slate',
                'headingFont' => 'manrope', 'bodyFont' => 'inter', 'headingWeight' => 800,
            ]],
            'emerald-drive' => ['Emerald Drive', 'Fresh, eco-friendly', [
                'brand' => '#047857', 'navy' => '#0B1F1A', 'gold' => '#FCD34D', 'neutral' => 'gray',
                'headingFont' => 'outfit', 'bodyFont' => 'dm-sans', 'headingWeight' => 700, 'buttonShape' => 'rounded',
            ]],
            'sunset' => ['Desert Sunset', 'Warm, adventurous', [
                'brand' => '#C2410C', 'navy' => '#1C1917', 'gold' => '#FDBA74', 'neutral' => 'stone',
                'headingFont' => 'sora', 'bodyFont' => 'dm-sans', 'headingWeight' => 700, 'headingTracking' => 'normal',
            ]],
            'royal-purple' => ['Royal Purple', 'Bold, premium', [
                'brand' => '#7C3AED', 'navy' => '#1E1B4B', 'gold' => '#C4B5FD', 'neutral' => 'zinc',
                'headingFont' => 'urbanist', 'bodyFont' => 'inter', 'headingWeight' => 800,
            ]],
            'luxury' => ['Black & Gold', 'Chauffeur-class luxury', [
                'brand' => '#A16207', 'navy' => '#141414', 'gold' => '#FACC15', 'neutral' => 'zinc',
                'headingFont' => 'playfair-display', 'bodyFont' => 'inter', 'headingWeight' => 700, 'headingTracking' => 'normal',
                'buttonShape' => 'square', 'cornerStyle' => 'sharp', 'headingScale' => 'dramatic', 'bodyLeading' => 'airy',
            ]],
            'teal-travel' => ['Teal Travel', 'Calm, modern', [
                'brand' => '#0F766E', 'navy' => '#071A1E', 'gold' => '#5EEAD4', 'neutral' => 'slate',
                'headingFont' => 'space-grotesk', 'bodyFont' => 'dm-sans', 'headingWeight' => 700, 'cornerStyle' => 'soft',
            ]],
            'graphite' => ['Graphite', 'Minimal, understated', [
                'brand' => '#334155', 'navy' => '#0F1115', 'gold' => '#CBD5E1', 'neutral' => 'zinc',
                'headingFont' => 'inter', 'bodyFont' => 'inter', 'headingWeight' => 700, 'headingScale' => 'subtle',
                'buttonShape' => 'rounded', 'cornerStyle' => 'soft',
            ]],
        ];
    }

    /** The full look of a preset (defaults plus its own values). */
    public static function presetLook(string $id): array
    {
        return [...array_intersect_key(self::DEFAULTS, array_flip(self::LOOK)), ...(self::presets()[$id][2] ?? [])];
    }

    public static function fontStack(string $id): string
    {
        [, $family, , $serif] = self::FONTS[$id] ?? self::FONTS['plus-jakarta-sans'];
        $fallback = $serif ? 'Georgia, "Times New Roman", serif' : 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif';

        return "'{$family}', {$fallback}";
    }
}
