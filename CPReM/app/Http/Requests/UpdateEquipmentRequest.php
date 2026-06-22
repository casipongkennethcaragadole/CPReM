<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $equipmentId = $this->route('equipment')->id;

        return [
            'equipment_type_id'      => 'sometimes|exists:equipment_types,id',
            'office_id'              => 'sometimes|exists:offices,id',
            'accountable_officer_id' => 'sometimes|exists:users,id',
            'brand'                  => 'sometimes|string|max:255',
            'model'                  => 'sometimes|string|max:255',
            'serial_number'          => "sometimes|string|max:255|unique:equipment,serial_number,{$equipmentId}",
            'property_number'        => "sometimes|string|max:255|unique:equipment,property_number,{$equipmentId}",
            'date_of_acquisition'    => 'nullable|date',
            'under_warranty'         => 'boolean',
            'warranty_expiry'        => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'serial_number.unique'   => 'This serial number is already registered.',
            'property_number.unique' => 'This property number is already registered.',
        ];
    }
}