<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Vehicle;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0'],
                ['loc' => route('vehicles.index'), 'priority' => '0.9'],
                ['loc' => route('about'), 'priority' => '0.6'],
                ['loc' => route('rates'), 'priority' => '0.8'],
                ['loc' => route('how-to-rent'), 'priority' => '0.7'],
                ['loc' => route('chauffeur'), 'priority' => '0.7'],
                ['loc' => route('corporate'), 'priority' => '0.7'],
                ['loc' => route('services'), 'priority' => '0.7'],
                ['loc' => route('contact'), 'priority' => '0.6'],
                ['loc' => route('terms'), 'priority' => '0.3'],
                ['loc' => route('privacy'), 'priority' => '0.3'],
            ];

            Service::active()->get()->each(function (Service $s) use (&$urls) {
                $urls[] = ['loc' => route('services.show', $s), 'priority' => '0.8', 'lastmod' => $s->updated_at?->toAtomString()];
            });

            Vehicle::published()->get(['id', 'slug', 'updated_at'])->each(function (Vehicle $v) use (&$urls) {
                $urls[] = ['loc' => route('vehicles.show', $v), 'priority' => '0.8', 'lastmod' => $v->updated_at?->toAtomString()];
            });

            // The declaration is added here, not in the view: on hosts with PHP's short_open_tag on,
            // "<?xml" inside a compiled view is read as PHP code and the page crashes.
            return '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
