<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::with('office');

        if ($request->filled('role'))
            $query->where('role', $request->role);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
            );
        }

        return UserResource::collection(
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
            'email'          => 'required|email|unique:users,email',
            'password'       => 'required|string|min:8|confirmed',
            'role'           => ['required', Rule::in(['admin', 'technician', 'officer'])],
            'office_id'      => 'nullable|exists:offices,id',
        ]);

        $user = User::create([
            'name'           => $validated['name'],
            'position_title' => $validated['position_title'] ?? null,
            'agency'         => $validated['agency'] ?? null,
            'division'       => $validated['division'] ?? null,
            'unit'           => $validated['unit'] ?? null,
            'email'          => $validated['email'],
            'password'       => Hash::make($validated['password']),
            'role'           => $validated['role'],
            'office_id'      => $validated['office_id'] ?? null,
        ]);

        return (new UserResource($user->load('office')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('office'));
    }

    public function update(Request $request, User $user): UserResource
    {
        $validated = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'position_title' => 'nullable|string|max:255',
            'agency'         => 'nullable|string|max:255',
            'division'       => 'nullable|string|max:255',
            'unit'           => 'nullable|string|max:255',
            'email'          => "sometimes|email|unique:users,email,{$user->id}",
            'password'       => 'nullable|string|min:8|confirmed',
            'role'           => ['sometimes', Rule::in(['admin', 'technician', 'officer'])],
            'office_id'      => 'nullable|exists:offices,id',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return new UserResource($user->load('office'));
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();
        return response()->json(['message' => 'User deleted successfully.']);
    }
}