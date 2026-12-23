<?php

use App\Models\Setting;
use Illuminate\Support\Number;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

if (! function_exists('setting')) {
    /** Read an editable site setting (cached). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('etb')) {
    /** Format an amount in Ethiopian Birr: "3,500 ETB". */
    function etb(float|int|string|null $amount): string
    {
        return Number::format((float) $amount, maxPrecision: 2).' ETB';
    }
}

if (! function_exists('safe_html')) {
    /** Sanitise rich text written in the admin before printing it unescaped. */
    function safe_html(?string $html): string
    {
        static $sanitizer = null;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->dropElement('img')
        );

        return $sanitizer->sanitize((string) $html);
    }
}

if (! function_exists('setting_image')) {
    /** Public URL of an image uploaded in Website settings, or null. */
    function setting_image(string $key): ?string
    {
        $path = setting($key);

        if (! is_string($path) || $path === '' || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }
}

if (! function_exists('photo_srcset')) {
    /**
     * The smaller copies of a photo that comes with the code, for <img srcset>:
     * images/journey/addis-skyline.jpg → images/sized/addis-skyline-{480,800,1200…}.webp. Null when there are none.
     */
    function photo_srcset(string $path, int $minWidth = 0): ?string
    {
        static $found = [];

        $name = pathinfo($path, PATHINFO_FILENAME);
        $found[$name] ??= array_values(array_filter([480, 800, 1200, 1280, 1600], fn (int $w) => is_file(public_path("images/sized/{$name}-{$w}.webp"))));

        return implode(', ', array_map(
            fn (int $w) => asset("images/sized/{$name}-{$w}.webp")." {$w}w",
            array_filter($found[$name], fn (int $w) => $w >= $minWidth),
        )) ?: null;
    }
}

if (! function_exists('photo_preview')) {
    /**
     * CSS that shows a tiny blurred copy of a photo behind the <img> until the real one arrives, or '' when there is
     * none (photos uploaded in the admin). Takes any path or URL of the photo: only its file name counts.
     */
    function photo_preview(?string $path, string $position = 'center'): string
    {
        static $previews = null;
        $previews ??= require resource_path('photo-previews.php');

        $name = pathinfo((string) $path, PATHINFO_FILENAME);
        $data = $previews[$name] ?? $previews[preg_replace('/-(\d{3,4}|thumb|card|large)$/', '', $name)] ?? null;

        return $data ? "background:url(data:image/webp;base64,{$data}) {$position}/cover no-repeat" : '';
    }
}

if (! function_exists('tel_href')) {
    function tel_href(?string $phone): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $phone);
    }
}

if (! function_exists('whatsapp_url')) {
    /** wa.me link to the company WhatsApp with an optional pre-filled message. */
    function whatsapp_url(?string $message = null): ?string
    {
        $number = preg_replace('/\D/', '', (string) setting('whatsapp'));

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }
}
