<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChecklistTemplate;
use App\Models\EquipmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistTemplateController extends Controller
{
    /**
     * GET /api/equipment-types/{slug}/checklist-template
     * Returns grouped checklist for PM form (existing endpoint)
     */
    public function byEquipmentType(string $slug): JsonResponse
    {
        $type = EquipmentType::where('slug', $slug)->firstOrFail();

        $items = ChecklistTemplate::active()
            ->where('equipment_type_id', $type->id)
            ->orderBy('sort_order')
            ->get();

        $grouped = $items
            ->groupBy('section')
            ->map(fn ($group) => $group->values());

        return response()->json([
            'equipment_type' => [
                'id'   => $type->id,
                'name' => $type->name,
                'slug' => $type->slug,
            ],
            'sections' => $grouped,
        ]);
    }

    /**
     * GET /api/checklist-templates?equipment_type_id=1
     * Returns all templates for management page
     */
    public function index(Request $request): JsonResponse
    {
        $query = ChecklistTemplate::with('equipmentType');

        if ($request->filled('equipment_type_id')) {
            $query->where('equipment_type_id', $request->equipment_type_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) =>
                $q->where('component', 'like', "%{$search}%")
                  ->orWhere('activity_performed', 'like', "%{$search}%")
                  ->orWhere('section', 'like', "%{$search}%")
            );
        }

        return response()->json([
            'data' => $query->orderBy('equipment_type_id')->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * POST /api/checklist-templates
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'equipment_type_id'  => 'required|exists:equipment_types,id',
            'section'            => 'required|string|max:255',
            'component'          => 'required|string|max:255',
            'activity_performed' => 'required|string|max:1000',
            'sort_order'         => 'nullable|integer|min:0',
            'is_active'          => 'boolean',
        ]);

        // Auto sort_order if not provided
        if (empty($validated['sort_order'])) {
            $max = ChecklistTemplate::where('equipment_type_id', $validated['equipment_type_id'])
                ->max('sort_order') ?? 0;
            $validated['sort_order'] = $max + 1;
        }

        $template = ChecklistTemplate::create($validated);

        return response()->json(['data' => $template->load('equipmentType')], 201);
    }

    /**
     * PUT /api/checklist-templates/{template}
     */
    public function update(Request $request, ChecklistTemplate $checklistTemplate): JsonResponse
    {
        $validated = $request->validate([
            'section'            => 'sometimes|string|max:255',
            'component'          => 'sometimes|string|max:255',
            'activity_performed' => 'sometimes|string|max:1000',
            'sort_order'         => 'nullable|integer|min:0',
            'is_active'          => 'boolean',
        ]);

        $checklistTemplate->update($validated);

        return response()->json(['data' => $checklistTemplate->load('equipmentType')]);
    }

    /**
     * DELETE /api/checklist-templates/{template}
     * Only deletes if no PM records reference it
     */
    public function destroy(ChecklistTemplate $checklistTemplate): JsonResponse
    {
        if ($checklistTemplate->pmChecklistItems()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete — this item has been used in PM records. Disable it instead.',
            ], 422);
        }

        $checklistTemplate->delete();

        return response()->json(['message' => 'Checklist item deleted successfully.']);
    }
}