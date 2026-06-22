<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'position_title' => $this->position_title,
            'agency'         => $this->agency,
            'division'       => $this->division,
            'unit'           => $this->unit,
            'email'          => $this->email,
            'role'           => $this->role,
            'office'         => new OfficeResource($this->whenLoaded('office')),
        ];
    }
}