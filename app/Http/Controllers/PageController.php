<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PageController extends Controller
{
    public const CACHE_HOME = 'page.home';

    public function home(): View
    {
        // Cached for 10 minutes and cleared whenever a vehicle, category or service changes.
        $data = Cache::remember(self::CACHE_HOME, 600, function () {
            $base = Vehicle::query()->published()->forRent()->where('status', '!=', VehicleStatus::Maintenance)->with(['media', 'category']);

            $featured = (clone $base)->featured()->orderBy('sort_order')->limit(6)->get();
            if ($featured->count() < 6) {
                $featured = $featured->concat(
                    (clone $base)->whereKeyNot($featured->modelKeys())->orderBy('sort_order')->limit(6 - $featured->count())->get()
                );
            }

            return [
                'featured' => $featured,
                'heroVehicle' => $featured->first(fn (Vehicle $v) => $v->hasMedia(Vehicle::MEDIA_GALLERY)) ?? $featured->first(),
                'categories' => VehicleCategory::active()->withCount(['vehicles' => fn ($q) => $q->published()->forRent()])->get(),
                'services' => Service::active()->with('media')->get(),
                'fleetCount' => (clone $base)->count(),
                'lowestRate' => (clone $base)->min('daily_rate'),
            ];
        });

        return view('pages.home', $data);
    }

    public function services(): View
    {
        return view('pages.services', [
            'services' => Service::active()->with('media')->get(),
        ]);
    }

    public function contact(Request $request): View
    {
        return view('pages.contact', [
            'vehicle' => $request->string('vehicle')->limit(160)->toString() ?: null,
            'service' => $request->string('service')->limit(140)->toString() ?: null,
        ]);
    }
}
