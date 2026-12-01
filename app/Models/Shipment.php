<?php

namespace App\Models;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, SoftDeletes;

    /** Columns the API/UI may sort by (whitelist prevents arbitrary column sorting). */
    public const SORTABLE = [
        'shipment_number', 'current_status', 'expected_departure_at',
        'expected_arrival_at', 'delay_minutes', 'created_at',
    ];

    /**
     * Mass-assignment protection. `shipment_number`, `current_status`,
     * `actual_arrival_at`, `created_by` and the delay_* columns are NOT
     * fillable: they are set only by ShipmentService / TrackingService /
     * EtaService, so a client cannot forge them.
     */
    protected $fillable = [
        'reference_number', 'customer_id', 'carrier_id', 'transport_mode', 'origin_id', 'destination_id',
        'cargo_type', 'weight_kg', 'volume_cbm',
        'expected_departure_at', 'expected_arrival_at', 'estimated_arrival_at',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => ShipmentStatus::class,
            'transport_mode' => TransportMode::class,
            'delay_severity' => Severity::class,
            'is_delayed' => 'boolean',
            'delay_minutes' => 'integer',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
        ];
    }

    // ---- Relationships -------------------------------------------------

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    /** One shipment has many items. */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /** One shipment has many tracking events (chronological). */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->latest('detected_at');
    }

    /** Current location = the most recent valid event that has coordinates. */
    public function latestPositionEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->ofMany(
            ['occurred_at' => 'max', 'id' => 'max'],
            function (Builder $query) {
                $query->whereNotNull('latitude')->whereNotNull('longitude');
            }
        );
    }

    // ---- Query scopes --------------------------------------------------

    /**
     * Row-level visibility: customers only see their own shipments.
     * Used by EVERY list query so it cannot be forgotten in a controller.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer()
            ? $query->where($query->getModel()->getTable().'.customer_id', $user->id)
            : $query;
    }

    /**
     * @param  array<string, mixed>  $f  validated filters (see ShipmentFilterRequest)
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['q'] ?? null, function (Builder $q, string $term) {
                $q->where(function (Builder $w) use ($term) {
                    $w->where('shipment_number', 'like', "%{$term}%")
                        ->orWhere('reference_number', 'like', "%{$term}%");
                });
            })
            ->when($f['status'] ?? null, fn (Builder $q, string $v) => $q->where('current_status', $v))
            ->when($f['transport_mode'] ?? null, fn (Builder $q, string $v) => $q->where('transport_mode', $v))
            ->when($f['carrier_id'] ?? null, fn (Builder $q, $v) => $q->where('carrier_id', $v))
            ->when($f['origin_id'] ?? null, fn (Builder $q, $v) => $q->where('origin_id', $v))
            ->when($f['destination_id'] ?? null, fn (Builder $q, $v) => $q->where('destination_id', $v))
            ->when($f['date_from'] ?? null, fn (Builder $q, string $v) => $q->where('expected_departure_at', '>=', $v.' 00:00:00'))
            ->when($f['date_to'] ?? null, fn (Builder $q, string $v) => $q->where('expected_departure_at', '<=', $v.' 23:59:59'))
            ->when($f['delayed'] ?? null, fn (Builder $q, string $v) => $q->where('is_delayed', $v === 'yes'));
    }

    /** Delayed and still on its way (what the dashboard calls "Delayed"). */
    public function scopeActiveDelayed(Builder $query): Builder
    {
        return $query->where('is_delayed', true)
            ->whereNotIn('current_status', [ShipmentStatus::DELIVERED->value, ShipmentStatus::CANCELLED->value]);
    }
}
