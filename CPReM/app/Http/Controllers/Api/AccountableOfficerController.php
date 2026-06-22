<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountableOfficer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountableOfficerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AccountableOfficer::with('office');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('position_title', 'like', "%{$search}%")
            );
        }

        if ($request->filled('office_id')) {
            $query->where('office_id', $request->office_id);
        }

        return response()->json(
            $query->orderBy('name')->paginate($request->per_page ?? 15)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'position_title' => 'nullable|string|max:255',
            'agency'         => 'nullable|string|max:255',
            'division'       => 'nullable|string|max:255',
            'unit'           => 'nullable|string|max:255',
            'office_id'      => 'nullable|exists:offices,id',
        ]);

        $officer = AccountableOfficer::create($validated);

        return response()->json(['data' => $officer->load('office')], 201);
    }

    public function show(AccountableOfficer $accountableOfficer): JsonResponse
    {
        return response()->json(['data' => $accountableOfficer->load('office')]);
    }

    public function update(Request $request, AccountableOfficer $accountableOfficer): JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'position_title' => 'nullable|string|max:255',
            'agency'         => 'nullable|string|max:255',
            'division'       => 'nullable|string|max:255',
            'unit'           => 'nullable|string|max:255',
            'office_id'      => 'nullable|exists:offices,id',
        ]);

        $accountableOfficer->update($validated);

        return response()->json(['data' => $accountableOfficer->load('office')]);
    }

    public function destroy(AccountableOfficer $accountableOfficer): JsonResponse
    {
        if ($accountableOfficer->equipment()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete officer with existing equipment assignments.',
            ], 422);
        }

        $accountableOfficer->delete();

        return response()->json(['message' => 'Accountable officer deleted successfully.']);
    }
}