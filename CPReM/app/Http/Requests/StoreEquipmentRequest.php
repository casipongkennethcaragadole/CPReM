<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipment_type_id'      => 'required|exists:equipment_types,id',
            'office_id'              => 'required|exists:offices,id',
            'accountable_officer_id' => 'required|exists:users,id',
            'brand'                  => 'required|string|max:255',
            'model'                  => 'required|string|max:255',
            'serial_number'          => 'required|string|max:255|unique:equipment,serial_number',
            'property_number'        => 'required|string|max:255|unique:equipment,property_number',
            'date_of_acquisition'    => 'nullable|date',
            'under_warranty'         => 'boolean',
            'warranty_expiry'        => 'nullable|date|after:today',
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