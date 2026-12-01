<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Admin only (route middleware role:admin). */
class LocationController extends Controller
{
    public function index(): View
    {
        return view('locations.index', [
            'locations' => Location::orderBy('name')->paginate(15),
            'mapLocations' => app(\App\Services\MapDataService::class)->locations(),
        ]);
    }

    public function store(StoreLocationRequest $request, AuditLogger $audit): RedirectResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'city', 'country']));

        return back()->with('status', 'Lokasi berhasil ditambahkan.');
    }

    public function destroy(Location $location, AuditLogger $audit): RedirectResponse
    {
        $used = Shipment::withTrashed()
            ->where(fn ($q) => $q->where('origin_id', $location->id)->orWhere('destination_id', $location->id))
            ->exists();

        if ($used) {
            return back()->withErrors(['location' => 'Lokasi ini dipakai oleh pengiriman sehingga tidak bisa dihapus.']);
        }

        $audit->log(request()->user(), 'location.deleted', $location, $location->only(['name', 'city', 'country']));
        $location->delete();

        return back()->with('status', 'Lokasi berhasil dihapus.');
    }
}
