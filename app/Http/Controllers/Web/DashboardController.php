<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\DashboardService;
use App\Services\MapDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, MapDataService $map): View
    {
        $user = $request->user();

        $recent = Shipment::query()->visibleTo($user)
            ->with(['customer:id,name', 'carrier:id,name', 'origin', 'destination'])
            ->latest('id')->limit(5)->get();

        return view('dashboard', [
            'summary' => $dashboard->summary($user),
            'recent' => $recent,
            'mapData' => $map->overview($user),
        ]);
    }
}
