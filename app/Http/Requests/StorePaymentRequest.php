<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'card_number' => preg_replace('/[\s-]+/', '', (string) $this->input('card_number')),
            'amount' => str_replace(['.', ' '], '', (string) $this->input('amount')),
        ]);
    }

    public function rules(): array
    {
        $card = fn () => Rule::requiredIf($this->input('method') === 'CARD');

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'amount' => ['required', 'numeric', 'min:1000', 'max:100000000000'],
            'card_number' => [$card(), 'nullable', 'digits_between:13,19', function ($a, $v, $fail) {
                if ($v !== null && $v !== '' && ! self::luhn((string) $v)) {
                    $fail('Nomor kartu tidak valid.');
                }
            }],
            'card_name' => [$card(), 'nullable', 'string', 'max:100'],
            'card_expiry' => [$card(), 'nullable', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/', function ($a, $v, $fail) {
                if (is_string($v) && preg_match('/^(\d{2})\/(\d{2})$/', $v, $m)
                    && \Carbon\Carbon::create(2000 + (int) $m[2], (int) $m[1], 1)->endOfMonth()->isPast()) {
                    $fail('Kartu sudah kedaluwarsa.');
                }
            }],
            'card_cvv' => [$card(), 'nullable', 'digits_between:3,4'],
            'bank_name' => [Rule::requiredIf($this->input('method') === 'BANK_TRANSFER'), 'nullable', Rule::in(Payment::BANKS)],
        ];
    }

    public function messages(): array
    {
        return [
            'card_expiry.regex' => 'Masa berlaku harus berformat BB/TT, contoh 08/29.',
            'card_number.digits_between' => 'Nomor kartu harus 13–19 digit.',
            'card_cvv.digits_between' => 'CVV harus 3 atau 4 digit.',
            'amount.min' => 'Jumlah bayar minimal Rp 1.000.',
        ];
    }

    public function attributes(): array
    {
        return [
            'shipment_id' => 'pengiriman', 'method' => 'metode pembayaran', 'amount' => 'jumlah bayar',
            'card_number' => 'nomor kartu', 'card_name' => 'nama pemegang kartu', 'card_expiry' => 'masa berlaku', 'card_cvv' => 'CVV',
            'bank_name' => 'bank',
        ];
    }

    private static function luhn(string $n): bool
    {
        $sum = 0;
        foreach (array_reverse(str_split($n)) as $i => $d) {
            $d = (int) $d;
            if ($i % 2 === 1) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
        }

        return $sum % 10 === 0;
    }
}
