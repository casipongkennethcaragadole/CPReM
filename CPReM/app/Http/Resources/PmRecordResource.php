<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PmRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'date_conducted' => $this->date_conducted->toDateString(),
            'diagnosis'      => $this->diagnosis,
            'action_taken'   => $this->action_taken,

            'equipment_status' => [
                'value' => $this->equipment_status->value,
                'label' => $this->equipment_status->label(),
            ],

            'is_acknowledged' => $this->is_acknowledged,
            'acknowledged_at' => $this->acknowledged_at?->toDateTimeString(),

            // Relationships
            'equipment'         => new EquipmentResource($this->whenLoaded('equipment')),
            'performed_by'      => new UserResource($this->whenLoaded('performedBy')),
            'technical_partner' => new UserResource($this->whenLoaded('technicalPartner')),
            'acknowledged_by'   => new UserResource($this->whenLoaded('acknowledgedBy')),
            'checklist_items'   => PmChecklistItemResource::collection($this->whenLoaded('checklistItems')),

            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}