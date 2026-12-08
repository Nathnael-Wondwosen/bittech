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
