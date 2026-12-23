<?php

namespace App\Support;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gzips pages on hosts that only compress static files. A page is about 230 KB of HTML, which is
 * most of the waiting time on a slow connection.
 *
 * Not a middleware: Livewire adds its scripts to finished pages when RequestHandled fires, so this
 * has to run after Livewire's own listener (see AppServiceProvider) or the admin panel gets no JavaScript.
 */
class CompressResponse
{
    public function __invoke(RequestHandled $event): void
    {
        $response = $event->response;

        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse
            || $response->headers->has('Content-Encoding')
            || ! function_exists('gzencode')
            || filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)
            || ! preg_match('~^(text/|application/(json|xml))~', (string) $response->headers->get('Content-Type', 'text/html'))) {
            return;
        }

        $response->setVary('Accept-Encoding', false);
        $content = (string) $response->getContent();

        if (strlen($content) < 1024 || ! in_array('gzip', $event->request->getEncodings(), true)) {
            return;
        }

        $response->setContent(gzencode($content, 6));
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->remove('Content-Length');
    }
}
