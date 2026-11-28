<?php

namespace App\Http\Requests;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(ExceptionStatus::values())],
            'severity' => ['sometimes', Rule::in(Severity::values())],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'resolution_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
