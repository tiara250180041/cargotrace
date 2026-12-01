<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Query-string validation for search / filter / sort / pagination (web + API). */
class ShipmentFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(ShipmentStatus::values())],
            'transport_mode' => ['nullable', Rule::in(TransportMode::values())],
            'carrier_id' => ['nullable', 'integer', 'exists:carriers,id'],
            'origin_id' => ['nullable', 'integer', 'exists:locations,id'],
            'destination_id' => ['nullable', 'integer', 'exists:locations,id'],
            'delayed' => ['nullable', Rule::in(['yes', 'no'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in(Shipment::SORTABLE)],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
