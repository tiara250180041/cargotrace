<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembayaran SIMULASI (tanpa gateway & tanpa uang sungguhan).
 * Nomor kartu penuh dan CVV hanya dipakai untuk validasi lalu dibuang — tidak pernah disimpan.
 */
class PaymentService
{
    public const DECLINED_TEST_CARD = '4000000000000002';

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param array<string, mixed> $d validated data */
    public function create(User $user, Shipment $shipment, array $d): Payment
    {
        return DB::transaction(function () use ($user, $shipment, $d) {
            $p = new Payment([
                'transaction_code' => 'TMP-'.Str::random(12),
                'shipment_id' => $shipment->id,
                'user_id' => $user->id,
                'method' => $d['method'],
                'amount' => (float) $d['amount'],
                'status' => 'PENDING',
            ]);

            match ($d['method']) {
                'CARD' => $this->applyCard($p, $d),
                'BANK_TRANSFER' => $this->applyBank($p, $d),
                default => $this->applyQris($p),
            };
            $p->save();
            $p->transaction_code = sprintf('TRX-%06d', $p->id);
            $p->save();

            $this->audit->log($user, 'payment.created', $p, null, $p->only(['transaction_code', 'method', 'amount', 'status']));

            return $p;
        });
    }

    public function confirm(Payment $p, User $actor): Payment
    {
        if (! $p->isPending()) {
            return $p;
        }
        if ($p->expires_at && $p->expires_at->isPast()) {
            $p->update(['status' => 'FAILED', 'failure_reason' => 'Batas waktu pembayaran habis.']);
        } else {
            $p->update(['status' => 'SUCCESS', 'paid_at' => now(), 'failure_reason' => null]);
        }
        $this->audit->log($actor, 'payment.confirmed', $p, null, $p->only(['transaction_code', 'status']));

        return $p;
    }

    /** @param array<string, mixed> $d */
    private function applyCard(Payment $p, array $d): void
    {
        $num = (string) $d['card_number'];
        $p->card_brand = self::brand($num);
        $p->card_last4 = substr($num, -4);
        $p->card_holder = Str::upper(trim((string) $d['card_name']));
        $p->card_expiry = $d['card_expiry'];
        if ($num === self::DECLINED_TEST_CARD) {
            $p->status = 'FAILED';
            $p->failure_reason = 'Kartu ditolak oleh bank penerbit (simulasi).';
        } else {
            $p->status = 'SUCCESS';
            $p->paid_at = now();
        }
    }

    /** @param array<string, mixed> $d */
    private function applyBank(Payment $p, array $d): void
    {
        $p->bank_name = $d['bank_name'];
        $p->va_number = '8808'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $p->expires_at = now()->addHours(24);
    }

    private function applyQris(Payment $p): void
    {
        $p->qris_ref = 'QRIS'.strtoupper(Str::random(12));
        $p->expires_at = now()->addMinutes(30);
    }

    public static function brand(string $n): string
    {
        return match (true) {
            str_starts_with($n, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $n) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $n) => 'Amex',
            str_starts_with($n, '35') => 'JCB',
            default => 'Kartu',
        };
    }
}
