<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePmRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pmRecord'));
    }

    public function rules(): array
    {
        return [
            'date_conducted'   => 'sometimes|date|before_or_equal:today',
            'diagnosis'        => 'nullable|string|max:5000',
            'action_taken'     => 'nullable|string|max:5000',
            'equipment_status' => ['sometimes', Rule::enum(EquipmentStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'date_conducted.before_or_equal' => 'The date conducted cannot be a future date.',
        ];
    }
}