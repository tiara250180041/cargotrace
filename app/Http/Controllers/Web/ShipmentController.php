<?php

namespace App\Http\Controllers\Web;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(ShipmentFilterRequest $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        return view('shipments.index', [
            'shipments' => $this->shipments->search($request->user(), $request->validated()),
            'filters' => $request->validated(),
            'carriers' => Carrier::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'city']),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.form', ['shipment' => new Shipment, ...$this->formData()]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Pengiriman berhasil dibuat.');
    }

    public function show(Shipment $shipment, EtaService $eta, \App\Services\MapDataService $mapData): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer', 'carrier', 'origin', 'destination', 'items',
            'trackingEvents.location', 'trackingEvents.user', 'exceptions.reporter',
        ]);

        $points = $shipment->trackingEvents
            ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
            ->map(fn ($e) => [
                'lat' => $e->latitude,
                'lng' => $e->longitude,
                'status' => $e->status->label(),
                'time' => $e->occurred_at->format('Y-m-d H:i'),
                'location' => $e->location?->name ?? sprintf('%.3f, %.3f', $e->latitude, $e->longitude),
                'exception' => $e->is_exception,
            ])->values();

        return view('shipments.show', [
            'shipment' => $shipment,
            'delay' => $eta->assessShipment($shipment),
            'map' => [
                'origin' => ['lat' => $shipment->origin->latitude, 'lng' => $shipment->origin->longitude, 'name' => $shipment->origin->name],
                'destination' => ['lat' => $shipment->destination->latitude, 'lng' => $shipment->destination->longitude, 'name' => $shipment->destination->name],
                'points' => $points,
                'current' => $mapData->point($shipment),
                'locations' => $mapData->locations(),
                'pollUrl' => route('shipments.position', $shipment),
                'searchUrl' => route('map.search'),
            ],
            'locations' => Location::orderBy('name')->get(['id', 'name', 'city']),
            'nextStatuses' => $shipment->current_status->isTerminal()
                ? []
                : collect($shipment->current_status->allowedNext())
                    ->when($shipment->current_status->allowsLocationUpdate(), fn ($c) => $c->prepend($shipment->current_status))
                    ->all(),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        return view('shipments.form', ['shipment' => $shipment->load('items'), ...$this->formData()]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $this->shipments->update($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Pengiriman berhasil diperbarui.');
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipments->delete($shipment, request()->user());

        return redirect()->route('shipments.index')->with('status', 'Pengiriman berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'customers' => User::where('role', UserRole::CUSTOMER->value)->orderBy('name')->get(['id', 'name', 'company']),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'city']),
            'cargoTypes' => config('cargotrace.cargo_types'),
        ];
    }
}
