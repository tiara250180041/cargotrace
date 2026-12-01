<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = ['CARD', 'BANK_TRANSFER', 'QRIS'];
    public const STATUSES = ['SUCCESS', 'PENDING', 'FAILED'];
    public const BANKS = ['BCA', 'Mandiri', 'BNI', 'BRI', 'Permata'];

    protected $fillable = [
        'transaction_code', 'shipment_id', 'user_id', 'method', 'amount', 'status',
        'card_brand', 'card_last4', 'card_holder', 'card_expiry', 'bank_name', 'va_number', 'qris_ref',
        'failure_reason', 'expires_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'float', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Customers see only their own transactions; staff see all. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('payments.user_id', $user->id) : $query;
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }
}
