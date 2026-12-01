<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated payload (StoreExceptionRequest)
     */
    public function create(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'] ?? null,
                'detected_at' => $data['detected_at'] ?? now(),
                'reported_by' => $actor->id,
            ]);

            $type = ExceptionType::from($data['type']);

            // Appears on the timeline as an "exception" event (distinct from normal events).
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'user_id' => $actor->id,
                'event_type' => TrackingEvent::TYPE_EXCEPTION,
                'status' => $shipment->current_status,
                'occurred_at' => $exception->detected_at,
                'description' => "Pengecualian dilaporkan: {$type->label()} (".\App\Support\Label::of($data['severity']).").",
                'is_exception' => true,
            ]);

            $this->audit->log($actor, 'exception.created', $exception, null, [
                'shipment_id' => $shipment->id,
                'type' => $type->value,
                'severity' => $data['severity'],
            ]);
            $this->notifications->notifyCustomer(
                $shipment,
                'exception_opened',
                'Pengecualian pada pengirimanmu',
                "{$type->label()} dilaporkan pada pengiriman {$shipment->shipment_number}."
            );

            return $exception;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException on an invalid status transition
     */
    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $old = ['status' => $exception->status->value, 'severity' => $exception->severity->value];
            $newStatus = isset($data['status']) ? ExceptionStatus::from($data['status']) : $exception->status;

            if (! $exception->status->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Perubahan status pengecualian tidak valid {$exception->status->label()} -> {$newStatus->label()}.",
                ]);
            }

            $exception->fill([
                'severity' => $data['severity'] ?? $exception->severity->value,
                'description' => $data['description'] ?? $exception->description,
                'resolution_note' => $data['resolution_note'] ?? $exception->resolution_note,
            ]);

            $justResolved = $exception->status !== ExceptionStatus::RESOLVED && $newStatus === ExceptionStatus::RESOLVED;
            $exception->status = $newStatus;

            if ($justResolved) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }
            $exception->save();

            $shipment = $exception->shipment;

            if ($justResolved) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'user_id' => $actor->id,
                    'event_type' => TrackingEvent::TYPE_EXCEPTION,
                    'status' => $shipment->current_status,
                    'occurred_at' => now(),
                    'description' => "Pengecualian selesai: {$exception->type->label()}.",
                    'is_exception' => true,
                ]);
                $this->notifications->notifyCustomer(
                    $shipment,
                    'exception_resolved',
                    'Pengecualian selesai',
                    "{$exception->type->label()} pada pengiriman {$shipment->shipment_number} telah diselesaikan."
                );
            }

            $this->audit->log($actor, 'exception.updated', $exception, $old, [
                'status' => $exception->status->value,
                'severity' => $exception->severity->value,
            ]);

            return $exception;
        });
    }
}
