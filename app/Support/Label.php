<?php

namespace App\Support;

/**
 * Indonesian display labels for stored codes. Codes in the database stay
 * English/uppercase (stable identifiers); only what the user reads is translated.
 */
final class Label
{
    private const MAP = [
        'CREATED' => 'Dibuat', 'BOOKED' => 'Dipesan', 'PICKED_UP' => 'Diambil',
        'IN_TRANSIT' => 'Dalam Perjalanan', 'DELIVERED' => 'Terkirim', 'CANCELLED' => 'Dibatalkan',
        'OPEN' => 'Terbuka', 'INVESTIGATING' => 'Diselidiki', 'RESOLVED' => 'Selesai',
        'LOW' => 'Rendah', 'MEDIUM' => 'Sedang', 'HIGH' => 'Tinggi',
        'DELAYED' => 'Terlambat', 'ON TIME' => 'Tepat Waktu', 'ON_TIME' => 'Tepat Waktu',
        'CUSTOMS_HOLD' => 'Tertahan Bea Cukai', 'WEATHER_DELAY' => 'Terlambat Karena Cuaca',
        'PORT_CONGESTION' => 'Kepadatan Pelabuhan', 'DAMAGED' => 'Barang Rusak',
        'MISROUTED' => 'Salah Rute', 'DOCUMENTATION_ISSUE' => 'Masalah Dokumen',
        'GENERAL' => 'Umum', 'CONTAINER' => 'Peti Kemas', 'REFRIGERATED' => 'Berpendingin',
        'HAZARDOUS' => 'Berbahaya', 'FRAGILE' => 'Mudah Pecah', 'BULK' => 'Curah',
        'PORT' => 'Pelabuhan', 'AIRPORT' => 'Bandara', 'WAREHOUSE' => 'Gudang', 'CITY' => 'Kota',
        'SUCCESS' => 'Berhasil', 'PENDING' => 'Menunggu', 'FAILED' => 'Gagal',
        'CARD' => 'Kartu Kredit/Debit', 'BANK_TRANSFER' => 'Transfer Bank', 'QRIS' => 'QRIS',
        'AIR' => 'Udara', 'SEA' => 'Laut', 'LAND' => 'Darat',
    ];

    public static function of(mixed $code): string
    {
        if ($code instanceof \BackedEnum) {
            $code = $code->value;
        }
        $code = (string) $code;

        return self::MAP[strtoupper($code)] ?? ucwords(strtolower(str_replace('_', ' ', $code)));
    }
}
