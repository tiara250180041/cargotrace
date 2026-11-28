<?php

namespace App\Enums;

/**
 * Shipment lifecycle state machine.
 *
 *   CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
 *      \         \
 *       +---------+--> CANCELLED   (only before pick-up)
 *
 * DELIVERED and CANCELLED are terminal: nothing may follow them.
 * All business rules about transitions live here so they can be unit-tested
 * without a database or HTTP request.
 */
enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::CREATED => [self::BOOKED, self::CANCELLED],
            self::BOOKED => [self::PICKED_UP, self::CANCELLED],
            self::PICKED_UP => [self::IN_TRANSIT],
            self::IN_TRANSIT => [self::DELIVERED],
            self::DELIVERED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedNext() === [];
    }

    /**
     * Whether a new tracking event may keep the same status (e.g. a new
     * position report while the cargo is still IN_TRANSIT).
     */
    public function allowsLocationUpdate(): bool
    {
        return $this === self::PICKED_UP || $this === self::IN_TRANSIT;
    }

    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->value)));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
