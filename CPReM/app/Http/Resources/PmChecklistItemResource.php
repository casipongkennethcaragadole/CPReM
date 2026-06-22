<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PmChecklistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'performed' => [
                'value' => $this->performed->value,
                'label' => $this->performed->label(),
            ],
            'condition' => [
                'value' => $this->condition->value,
                'label' => $this->condition->label(),
            ],
            'notes'    => $this->notes,
            'template' => new ChecklistTemplateResource($this->whenLoaded('template')),
        ];
    }
}