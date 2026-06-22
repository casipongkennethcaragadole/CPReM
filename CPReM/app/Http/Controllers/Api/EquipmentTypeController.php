<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EquipmentTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => EquipmentType::withCount('equipment')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255|unique:equipment_types,name',
            'pm_interval_months' => 'nullable|integer|min:1|max:60',
        ]);

        $validated['slug'] = Str::slug($validated['name'], '_');

        // Ensure slug is unique
        $original = $validated['slug'];
        $count    = 1;
        while (EquipmentType::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $original . '_' . $count++;
        }

        $type = EquipmentType::create($validated);

        return response()->json(['data' => $type], 201);
    }

    public function update(Request $request, EquipmentType $equipmentType): JsonResponse
    {
        $validated = $request->validate([
            'name'               => "required|string|max:255|unique:equipment_types,name,{$equipmentType->id}",
            'pm_interval_months' => 'nullable|integer|min:1|max:60',
        ]);

        $equipmentType->update($validated);

        return response()->json(['data' => $equipmentType]);
    }

    public function destroy(EquipmentType $equipmentType): JsonResponse
    {
        if ($equipmentType->equipment()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete — this type has existing equipment assigned to it.',
            ], 422);
        }

        $equipmentType->delete();

        return response()->json(['message' => 'Equipment type deleted successfully.']);
    }
}