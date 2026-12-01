<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');

        $exceptions = ShipmentException::query()
            ->whereIn('shipment_id', Shipment::query()->visibleTo($user)->select('shipments.id'))
            ->when(in_array($status, ExceptionStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->with('shipment:id,shipment_number')
            ->latest('detected_at')
            ->paginate(15)
            ->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'statuses' => ExceptionStatus::cases(),
            'severities' => Severity::cases(),
            'currentStatus' => $status,
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $service): RedirectResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $service->create($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Pengecualian berhasil dilaporkan.');
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $service): RedirectResponse
    {
        Gate::authorize('update', $exception);

        $service->update($exception, $request->validated(), $request->user());

        return back()->with('status', 'Pengecualian berhasil diperbarui.');
    }
}
