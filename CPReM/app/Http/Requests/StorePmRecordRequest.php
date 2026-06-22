<?php

namespace App\Http\Requests;

use App\Enums\ConditionStatus;
use App\Enums\EquipmentStatus;
use App\Enums\PerformedStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePmRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\PmRecord::class);
    }

    public function rules(): array
    {
        return [
            'equipment_id'                            => 'required|exists:equipment,id',
            'performed_by_id'                         => 'required|exists:users,id',
            'technical_partner_id'                    => 'nullable|exists:users,id',
            'date_conducted'                          => 'required|date|before_or_equal:today',
            'diagnosis'                               => 'nullable|string|max:5000',
            'action_taken'                            => 'nullable|string|max:5000',
            'equipment_status'                        => ['required', Rule::enum(EquipmentStatus::class)],

            'checklist_items'                         => 'required|array|min:1',
            'checklist_items.*.checklist_template_id' => 'required|exists:checklist_templates,id',
            'checklist_items.*.performed'             => ['required', Rule::enum(PerformedStatus::class)],
            'checklist_items.*.condition'             => ['required', Rule::enum(ConditionStatus::class)],
            'checklist_items.*.notes'                 => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'date_conducted.before_or_equal'                      => 'The date conducted cannot be a future date.',
            'checklist_items.required'                            => 'At least one checklist item is required.',
            'checklist_items.*.checklist_template_id.required'    => 'Each checklist item must reference a template.',
            'checklist_items.*.performed.required'                => 'Please mark each checklist item as performed.',
            'checklist_items.*.condition.required'                => 'Please set a condition for each checklist item.',
        ];
    }
}