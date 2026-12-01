<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Shipment;
use Illuminate\Database\Seeder;

/** Contoh transaksi (simulasi) agar halaman Transaksi tidak kosong saat demo. */
class PaymentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Payment::exists()) {
            return;
        }
        $combos = [
            ['CARD', 'SUCCESS'], ['BANK_TRANSFER', 'PENDING'], ['QRIS', 'SUCCESS'], ['CARD', 'FAILED'], ['BANK_TRANSFER', 'SUCCESS'], ['QRIS', 'PENDING'],
        ];
        foreach (Shipment::orderBy('id')->take(count($combos))->get() as $i => $s) {
            [$method, $status] = $combos[$i];
            $p = Payment::create([
                'transaction_code' => 'TMP-seed'.$i,
                'shipment_id' => $s->id, 'user_id' => $s->customer_id, 'method' => $method,
                'amount' => max(1000, round($s->weight_kg * 5000 / 1000) * 1000), 'status' => $status,
                'card_brand' => $method === 'CARD' ? 'Visa' : null, 'card_last4' => $method === 'CARD' ? '4242' : null,
                'card_holder' => $method === 'CARD' ? 'PELANGGAN DEMO' : null, 'card_expiry' => $method === 'CARD' ? '12/29' : null,
                'bank_name' => $method === 'BANK_TRANSFER' ? 'BCA' : null,
                'va_number' => $method === 'BANK_TRANSFER' ? '8808'.str_pad((string) (100000000000 + $i), 12, '0', STR_PAD_LEFT) : null,
                'qris_ref' => $method === 'QRIS' ? 'QRISDEMO'.str_pad((string) $i, 4, '0', STR_PAD_LEFT) : null,
                'failure_reason' => $status === 'FAILED' ? 'Kartu ditolak oleh bank penerbit (simulasi).' : null,
                'expires_at' => $status === 'PENDING' ? now()->addDay() : null,
                'paid_at' => $status === 'SUCCESS' ? now()->subDays($i) : null,
            ]);
            $p->forceFill(['transaction_code' => sprintf('TRX-%06d', $p->id), 'created_at' => now()->subDays($i)])->save();
        }
    }
}
