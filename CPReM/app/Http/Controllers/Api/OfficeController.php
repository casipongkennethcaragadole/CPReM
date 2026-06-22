<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Office;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfficeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Office::withCount('equipment');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('division', 'like', "%{$search}%")
            );
        }

        return response()->json(
            $query->orderBy('name')->paginate($request->per_page ?? 15)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255|unique:offices,name',
            'division' => 'nullable|string|max:255',
        ]);

        $office = Office::create($validated);

        return response()->json(['data' => $office], 201);
    }

    public function show(Office $office): JsonResponse
    {
        return response()->json(['data' => $office->loadCount('equipment')]);
    }

    public function update(Request $request, Office $office): JsonResponse
    {
        $validated = $request->validate([
            'name'     => "sometimes|string|max:255|unique:offices,name,{$office->id}",
            'division' => 'nullable|string|max:255',
        ]);

        $office->update($validated);

        return response()->json(['data' => $office]);
    }

    public function destroy(Office $office): JsonResponse
    {
        if ($office->equipment()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete office with existing equipment.',
            ], 422);
        }

        $office->delete();

        return response()->json(['message' => 'Office deleted successfully.']);
    }
}