<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user->tokens()->where('name', $request->device_name ?? 'web')->delete();

        $token = $user->createToken(
            $request->device_name ?? 'web',
            $this->abilitiesFor($user)
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => new UserResource($user->load('office')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Logged out from all devices.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('office'));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed successfully.']);
    }

    private function abilitiesFor(User $user): array
    {
        return match ($user->role) {
            'admin'      => ['*'],
            'technician' => [
                'equipment:view', 'equipment:create', 'equipment:update',
                'pm-records:view', 'pm-records:create', 'pm-records:update',
            ],
            'officer'    => [
                'equipment:view',
                'pm-records:view', 'pm-records:acknowledge',
            ],
            default => [],
        };
    }
}