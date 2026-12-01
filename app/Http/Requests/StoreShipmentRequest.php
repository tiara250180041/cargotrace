<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization is done by ShipmentPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:50', 'unique:shipments,reference_number'],
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::CUSTOMER->value)],
            'carrier_id' => ['required', 'integer', Rule::exists('carriers', 'id')->where('is_active', true)],
            'transport_mode' => ['nullable', Rule::in(TransportMode::values())],
            'origin_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_id' => ['required', 'integer', 'exists:locations,id', 'different:origin_id'],
            'cargo_type' => ['required', Rule::in(config('cargotrace.cargo_types'))],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'volume_cbm' => ['nullable', 'numeric', 'gte:0', 'max:99999999'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'estimated_arrival_at' => ['nullable', 'date', 'after:expected_departure_at'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'gte:0'],
        ];
    }
}
