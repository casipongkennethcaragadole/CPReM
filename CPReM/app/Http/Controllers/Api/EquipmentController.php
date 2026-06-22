<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        

        $query = Equipment::with(['type', 'office', 'accountableOfficer']);

        if ($request->filled('office_id')) {
            $query->where('office_id', $request->office_id);
        }

        if ($request->filled('equipment_type_id')) {
            $query->where('equipment_type_id', $request->equipment_type_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('property_number', 'like', "%{$search}%");
            });
        }

        return EquipmentResource::collection(
            $query->latest()->paginate($request->per_page ?? 15)
        );
    }

    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        $equipment = Equipment::create($request->validated());

        return (new EquipmentResource(
            $equipment->load(['type', 'office', 'accountableOfficer'])
        ))->response()->setStatusCode(201);
    }

    public function show(Equipment $equipment): EquipmentResource
    {
        

        return new EquipmentResource(
            $equipment->load([
                'type',
                'office',
                'accountableOfficer',
                'pmRecords' => fn ($q) => $q->with('performedBy')->limit(5),
            ])
        );
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): EquipmentResource
    {
        $equipment->update($request->validated());

        return new EquipmentResource(
            $equipment->load(['type', 'office', 'accountableOfficer'])
        );
    }

    public function destroy(Equipment $equipment): JsonResponse
    {
        

        $equipment->delete();

        return response()->json(['message' => 'Equipment deleted successfully.']);
    }
}