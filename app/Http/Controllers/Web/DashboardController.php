<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();

        $recent = Shipment::query()->visibleTo($user)
            ->with(['customer:id,name', 'carrier:id,name', 'origin', 'destination'])
            ->latest('id')->limit(5)->get();

        // Latest known position of in-transit shipments, for the dashboard map.
        $mapPoints = Shipment::query()->visibleTo($user)
            ->where('current_status', 'IN_TRANSIT')
            ->with('latestPositionEvent')
            ->limit(30)->get()
            ->filter(fn ($s) => $s->latestPositionEvent)
            ->map(fn ($s) => [
                'number' => $s->shipment_number,
                'status' => $s->current_status->label(),
                'delayed' => $s->is_delayed,
                'lat' => $s->latestPositionEvent->latitude,
                'lng' => $s->latestPositionEvent->longitude,
                'time' => $s->latestPositionEvent->occurred_at->format('Y-m-d H:i'),
            ])->values();

        return view('dashboard', [
            'summary' => $dashboard->summary($user),
            'recent' => $recent,
            'mapPoints' => $mapPoints,
        ]);
    }
}
