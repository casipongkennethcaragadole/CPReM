<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChecklistTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'section'            => $this->section,
            'component'          => $this->component,
            'activity_performed' => $this->activity_performed,
            'sort_order'         => $this->sort_order,
        ];
    }
}