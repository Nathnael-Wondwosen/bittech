<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(): View
    {
        return view('pages.vehicles.index');
    }

    public function show(Request $request, Vehicle $vehicle): View
    {
        abort_unless($vehicle->is_published, 404);

        $vehicle->load(['media', 'category']);

        $similar = Vehicle::query()
            ->published()
            ->where('status', '!=', VehicleStatus::Maintenance)
            ->where('vehicle_category_id', $vehicle->vehicle_category_id)
            ->whereKeyNot($vehicle->getKey())
            ->with(['media', 'category'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('pages.vehicles.show', [
            'vehicle' => $vehicle,
            'similar' => $similar,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ]);
    }
}
