<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Admin only (route middleware role:admin). */
class CarrierController extends Controller
{
    public function index(): View
    {
        return view('carriers.index', ['carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(15)]);
    }

    public function store(StoreCarrierRequest $request, AuditLogger $audit): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());
        $audit->log($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return back()->with('status', 'Pengangkut berhasil ditambahkan.');
    }

    public function destroy(Carrier $carrier, AuditLogger $audit): RedirectResponse
    {
        if ($carrier->shipments()->withTrashed()->exists()) {
            return back()->withErrors(['carrier' => 'Pengangkut ini punya pengiriman sehingga tidak bisa dihapus. Nonaktifkan saja.']);
        }

        $audit->log(request()->user(), 'carrier.deleted', $carrier, $carrier->only(['name', 'code']));
        $carrier->delete();

        return back()->with('status', 'Pengangkut berhasil dihapus.');
    }
}
