<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds tracking events and moves the shipment through its lifecycle.
 * Events are append-only: old rows are never modified.
 */
class TrackingService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated payload (StoreTrackingEventRequest)
     *
     * @throws ValidationException when the status transition or the time order is invalid
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            // Lock the row so two operators cannot add conflicting events at once.
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->getKey());

            $from = $shipment->current_status;
            $to = ShipmentStatus::from($data['status']);
            $this->assertValidTransition($from, $to);

            $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();
            $this->assertChronological($shipment, $occurredAt);

            [$latitude, $longitude, $locationId] = $this->resolveCoordinates($data);

            $statusChanged = $from !== $to;

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $locationId,
                'user_id' => $actor->id,
                'event_type' => $statusChanged ? TrackingEvent::TYPE_STATUS_CHANGE : TrackingEvent::TYPE_LOCATION_UPDATE,
                'status' => $to,
                'occurred_at' => $occurredAt,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description']
                    ?? ($statusChanged ? "Status berubah dari {$from->label()} ke {$to->label()}." : 'Pembaruan posisi.'),
                'is_exception' => false,
            ]);

            $wasDelayed = $shipment->is_delayed;
            $shipment->current_status = $to;
            if ($to === ShipmentStatus::DELIVERED) {
                $shipment->actual_arrival_at = $occurredAt;
            }
            $this->eta->apply($shipment);
            $shipment->save();

            $this->audit->log($actor, 'tracking.added', $shipment, ['status' => $from->value], [
                'status' => $to->value,
                'event_id' => $event->id,
            ]);

            if ($statusChanged) {
                $this->notifications->notifyCustomer(
                    $shipment,
                    'status_changed',
                    'Status pengiriman diperbarui',
                    "Pengiriman {$shipment->shipment_number} sekarang berstatus {$to->label()}."
                );
            }

            if (! $wasDelayed && $shipment->is_delayed) {
                $this->notifications->notifyCustomer(
                    $shipment,
                    'shipment_delayed',
                    'Pengiriman terlambat',
                    "Pengiriman {$shipment->shipment_number} terlambat ".EtaService::formatDuration($shipment->delay_minutes).'.'
                );
                $this->notifications->notifyStaff(
                    $shipment,
                    'shipment_delayed',
                    'Pengiriman terlambat',
                    "{$shipment->shipment_number} terlambat (".\App\Support\Label::of($shipment->delay_severity).")."
                );
            }

            return $event;
        });
    }

    /**
     * Same status is only allowed for position updates while moving.
     * Terminal statuses (DELIVERED, CANCELLED) accept nothing.
     */
    public function assertValidTransition(ShipmentStatus $from, ShipmentStatus $to): void
    {
        if ($from->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => "Pengiriman sudah berstatus {$from->label()}; status tidak bisa diubah lagi.",
            ]);
        }

        if ($from === $to && $from->allowsLocationUpdate()) {
            return;
        }

        if (! $from->canTransitionTo($to)) {
            $allowed = implode(', ', array_map(fn (ShipmentStatus $s) => $s->label(), $from->allowedNext()));

            throw ValidationException::withMessages([
                'status' => "Perubahan status tidak valid {$from->label()} -> {$to->label()}. Status berikutnya yang diizinkan: {$allowed}.",
            ]);
        }
    }

    private function assertChronological(Shipment $shipment, Carbon $occurredAt): void
    {
        $latest = TrackingEvent::query()
            ->where('shipment_id', $shipment->id)
            ->orderByDesc('occurred_at')
            ->first();

        if ($latest && $occurredAt->lt($latest->occurred_at->copy()->startOfMinute())) { // form memakai presisi menit
            throw ValidationException::withMessages([
                'occurred_at' => 'Waktu peristiwa tidak boleh lebih awal dari peristiwa terakhir ('
                    .$latest->occurred_at->format('Y-m-d H:i').').',
            ]);
        }
    }

    /**
     * Use explicit coordinates if given, otherwise fall back to the chosen location.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: float|null, 1: float|null, 2: int|null}
     */
    private function resolveCoordinates(array $data): array
    {
        $locationId = $data['location_id'] ?? null;
        $lat = $data['latitude'] ?? null;
        $lng = $data['longitude'] ?? null;

        if (($lat === null || $lng === null) && $locationId) {
            $location = Location::find($locationId);
            $lat = $location?->latitude;
            $lng = $location?->longitude;
        }

        return [
            $lat !== null ? (float) $lat : null,
            $lng !== null ? (float) $lng : null,
            $locationId ? (int) $locationId : null,
        ];
    }
}
