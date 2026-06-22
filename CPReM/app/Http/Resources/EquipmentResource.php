<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'brand'               => $this->brand,
            'model'               => $this->model,
            'serial_number'       => $this->serial_number,
            'property_number'     => $this->property_number,
            'date_of_acquisition' => $this->date_of_acquisition?->toDateString(),
            'under_warranty'      => $this->under_warranty,
            'warranty_expiry'     => $this->warranty_expiry?->toDateString(),
            'is_under_warranty'   => $this->is_under_warranty,

            // Relationships
            'type'                => new EquipmentTypeResource($this->whenLoaded('type')),
            'office'              => new OfficeResource($this->whenLoaded('office')),
            'accountable_officer' => new UserResource($this->whenLoaded('accountableOfficer')),
            'pm_records'          => PmRecordResource::collection($this->whenLoaded('pmRecords')),

            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}