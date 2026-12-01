<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT/PATCH. Fields are optional; `current_status` is intentionally absent:
 * status can only change through tracking events (state machine).
 */
class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('shipment')?->id;

        return [
            'reference_number' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('shipments', 'reference_number')->ignore($id)],
            'customer_id' => ['sometimes', 'integer', Rule::exists('users', 'id')->where('role', UserRole::CUSTOMER->value)],
            'carrier_id' => ['sometimes', 'integer', Rule::exists('carriers', 'id')->where('is_active', true)],
            'transport_mode' => ['sometimes', Rule::in(TransportMode::values())],
            'origin_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'destination_id' => ['sometimes', 'integer', 'exists:locations,id', 'different:origin_id'],
            'cargo_type' => ['sometimes', Rule::in(config('cargotrace.cargo_types'))],
            'weight_kg' => ['sometimes', 'numeric', 'gt:0', 'max:99999999'],
            'volume_cbm' => ['sometimes', 'nullable', 'numeric', 'gte:0', 'max:99999999'],
            'expected_departure_at' => ['sometimes', 'date'],
            'expected_arrival_at' => ['sometimes', 'date'],
            'estimated_arrival_at' => ['sometimes', 'nullable', 'date'],
            'items' => ['sometimes', 'array', 'max:50'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'gte:0'],
        ];
    }
}
