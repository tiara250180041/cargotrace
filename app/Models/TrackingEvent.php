<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    public const TYPE_STATUS_CHANGE = 'STATUS_CHANGE';

    public const TYPE_LOCATION_UPDATE = 'LOCATION_UPDATE';

    public const TYPE_EXCEPTION = 'EXCEPTION';

    protected $fillable = [
        'shipment_id', 'location_id', 'user_id', 'event_type', 'status',
        'occurred_at', 'latitude', 'longitude', 'description', 'is_exception',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'occurred_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_exception' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
