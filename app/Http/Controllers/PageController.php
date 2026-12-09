<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Support\LegalText;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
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

            // Gallery: latest photos of published vehicles (section is hidden until there are enough).
            $gallery = Media::query()
                ->where('model_type', (new Vehicle)->getMorphClass())
                ->where('collection_name', Vehicle::MEDIA_GALLERY)
                ->whereIn('model_id', Vehicle::query()->published()->select('id'))
                ->latest('id')
                ->limit(8)
                ->get();

            return [
                'gallery' => $gallery,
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

    public function about(): View
    {
        $base = Vehicle::query()->published()->forRent()->where('status', '!=', VehicleStatus::Maintenance);

        return view('pages.about', [
            'services' => Service::active()->with('media')->get(),
            'fleetCount' => (clone $base)->count(),
            'lowestRate' => (clone $base)->min('daily_rate'),
            'categoryCount' => VehicleCategory::active()->count(),
            'showcase' => (clone $base)->with('media')->whereHas('media')->orderByDesc('is_featured')->orderBy('sort_order')->first(),
        ]);
    }

    /** Rates & Pricing: every published rental vehicle, grouped by category. */
    public function rates(): View
    {
        $vehicles = Vehicle::query()->published()->forRent()->with(['category', 'media'])
            ->orderBy('daily_rate')->get();

        return view('pages.rates', [
            'groups' => $vehicles->groupBy(fn (Vehicle $v) => $v->category?->name ?? 'Other')
                ->sortBy(fn ($group) => $group->first()->category?->sort_order ?? PHP_INT_MAX),
            'lowestRate' => $vehicles->min('daily_rate'),
            'lowestDriverRate' => $vehicles->where('driver_daily_rate', '>', 0)->min('driver_daily_rate'),
            'hasWeekly' => $vehicles->whereNotNull('weekly_rate')->isNotEmpty(),
            'hasMonthly' => $vehicles->whereNotNull('monthly_rate')->isNotEmpty(),
        ]);
    }

    public function howToRent(): View
    {
        return view('pages.how-to-rent');
    }

    public function corporate(): View
    {
        return view('pages.corporate', [
            'categories' => VehicleCategory::active()->withCount(['vehicles' => fn ($q) => $q->published()->forRent()])->get(),
            'fleetCount' => Vehicle::query()->published()->forRent()->count(),
        ]);
    }

    /** Chauffeur & airport transfer: vehicles that can be booked with a driver. */
    public function chauffeur(): View
    {
        $vehicles = Vehicle::query()->published()->forRent()
            ->where(fn ($q) => $q->where('driver_daily_rate', '>', 0)->orWhere('driver_required', true))
            ->with(['category', 'media'])
            ->orderByDesc('is_featured')->orderBy('daily_rate')
            ->limit(6)->get();

        return view('pages.chauffeur', ['vehicles' => $vehicles]);
    }

    public function myBooking(): View
    {
        return view('pages.my-booking');
    }

    public function services(): View
    {
        return view('pages.services', [
            'services' => Service::active()->with('media')->get(),
        ]);
    }

    public function terms(): View
    {
        return view('pages.legal', [
            'title' => 'Rental Terms & Conditions',
            'description' => 'Booking, payment, deposit, cancellation and vehicle-use terms for renting a car from '.setting('company_name').'.',
            'body' => setting('terms') ?: LegalText::terms(),
        ]);
    }

    public function privacy(): View
    {
        return view('pages.legal', [
            'title' => 'Privacy Policy',
            'description' => 'How '.setting('company_name').' collects, uses and protects your personal data.',
            'body' => setting('privacy') ?: LegalText::privacy(),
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
