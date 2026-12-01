<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /** Tracking page: look up a shipment by number + latest events across visible shipments. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($number = trim((string) $request->query('number'))) {
            $shipment = Shipment::query()->visibleTo($user)->where('shipment_number', $number)->first();

            if ($shipment) {
                return redirect()->route('shipments.show', $shipment);
            }

            return back()->withErrors(['number' => "Pengiriman dengan nomor {$number} tidak ditemukan."]);
        }

        $events = TrackingEvent::query()
            ->whereIn('shipment_id', Shipment::query()->visibleTo($user)->select('shipments.id'))
            ->with(['shipment:id,shipment_number,transport_mode', 'location', 'user:id,name'])
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate(15);

        // Active (not delivered / cancelled) shipments per transport mode, for the three mode cards.
        $activeByMode = Shipment::query()->visibleTo($user)
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->toBase()->selectRaw('transport_mode, count(*) as total')->groupBy('transport_mode')
            ->pluck('total', 'transport_mode');

        return view('tracking.index', ['events' => $events, 'activeByMode' => $activeByMode]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        $tracking->addEvent($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Peristiwa pelacakan berhasil ditambahkan.');
    }
}
