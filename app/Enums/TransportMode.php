<?php

namespace App\Enums;

/** How a shipment travels: by air (plane), sea (ship) or land (truck / motorbike). */
enum TransportMode: string
{
    case AIR = 'AIR';
    case SEA = 'SEA';
    case LAND = 'LAND';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::AIR => 'Udara (Pesawat)',
            self::SEA => 'Laut (Kapal)',
            self::LAND => 'Darat (Truk / Motor)',
        };
    }

    /** Short name used next to the icon in tables. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::AIR => 'Udara',
            self::SEA => 'Laut',
            self::LAND => 'Darat',
        };
    }

    /** Vehicle icon (emoji works everywhere: tables, dashboard and Leaflet markers). */
    public function icon(): string
    {
        return match ($this) {
            self::AIR => '✈️',
            self::SEA => '🚢',
            self::LAND => '🚚',
        };
    }

    /** Tailwind classes for the small pill. */
    public function pillClasses(): string
    {
        return match ($this) {
            self::AIR => 'bg-sky-100 text-sky-700',
            self::SEA => 'bg-blue-100 text-blue-700',
            self::LAND => 'bg-amber-100 text-amber-700',
        };
    }

    /** Colour of the map marker ring. */
    public function color(): string
    {
        return match ($this) {
            self::AIR => '#0ea5e9',
            self::SEA => '#2563eb',
            self::LAND => '#d97706',
        };
    }
}
