<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Server-side search + filter + sort + pagination.
     *
     * @param  array<string, mixed>  $filters
     */
    public function search(User $user, array $filters): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, Shipment::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = (int) ($filters['per_page'] ?? config('cargotrace.per_page'));

        return Shipment::query()
            ->visibleTo($user)
            ->filter($filters)
            ->with(['customer:id,name,email,company,role', 'carrier:id,name,code,is_active', 'origin', 'destination'])
            ->orderBy($sort, $dir)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data  validated payload (StoreShipmentRequest)
     */
    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $shipment = new Shipment($data);          // only $fillable fields are accepted
            $shipment->shipment_number = 'TMP-'.Str::random(20); // replaced right after we know the id
            $shipment->transport_mode ??= \App\Enums\TransportMode::SEA;
            $shipment->current_status = ShipmentStatus::CREATED;
            $shipment->created_by = $actor->id;
            $this->eta->apply($shipment);
            $shipment->save();

            $shipment->shipment_number = sprintf('CT-%06d', $shipment->id);
            $shipment->save();

            foreach ($items as $item) {
                $shipment->items()->create($item);
            }

            $origin = Location::find($shipment->origin_id);
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $origin?->id,
                'user_id' => $actor->id,
                'event_type' => TrackingEvent::TYPE_STATUS_CHANGE,
                'status' => ShipmentStatus::CREATED,
                'occurred_at' => now(),
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Pengiriman dibuat.',
            ]);

            $this->audit->log($actor, 'shipment.created', $shipment, null, [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $shipment->customer_id,
            ]);
            $this->notifications->notifyCustomer(
                $shipment,
                'shipment_created',
                'Pengiriman dibuat',
                "Pengiriman {$shipment->shipment_number} telah dibuat."
            );

            return $shipment;
        });
    }

    /**
     * Update shipment data. Status is NOT editable here: it can only change
     * through TrackingService (validated state machine).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $shipment->fill($data);

            if ($shipment->expected_arrival_at->lte($shipment->expected_departure_at)) {
                throw ValidationException::withMessages([
                    'expected_arrival_at' => 'Perkiraan tiba harus setelah perkiraan berangkat.',
                ]);
            }

            $dirty = $shipment->getDirty();
            $old = array_intersect_key($shipment->getOriginal(), $dirty);

            $wasDelayed = $shipment->is_delayed;
            $this->eta->apply($shipment);
            $shipment->save();

            if ($items !== null) {
                $shipment->items()->delete();
                foreach ($items as $item) {
                    $shipment->items()->create($item);
                }
            }

            $this->audit->log($actor, 'shipment.updated', $shipment, $old, $dirty);

            if (! $wasDelayed && $shipment->is_delayed) {
                $this->notifications->notifyCustomer(
                    $shipment,
                    'shipment_delayed',
                    'Pengiriman terlambat',
                    "Pengiriman {$shipment->shipment_number} terlambat. Lihat halaman pengiriman untuk detailnya."
                );
            }

            return $shipment->refresh();
        });
    }

    /** Soft delete (history is kept; only administrators may do this - see ShipmentPolicy). */
    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log($actor, 'shipment.deleted', $shipment, [
                'shipment_number' => $shipment->shipment_number,
                'status' => $shipment->current_status->value,
            ]);
            $shipment->delete();
        });
    }
}
