<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            if (!Auth::attempt($request->only('email', 'password'))) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }

            $user = Auth::user();
            $token = $user->createToken('api-token')->plainTextToken;

            // OPTIMIZATION: Use cached permission resolver instead of getAllPermissions()
            $resolver = app(\App\Services\PermissionResolverService::class);
            $permissionSlugs = $resolver->getCachedPermissions($user);

            // OPTIMIZATION: Load only needed fields
            $userData = $user->load([
                'location:id,name,code,address',
                'roles:id,name,slug'
            ])->toArray();
            $userData['permissions'] = $permissionSlugs;

            return response()->json([
                'user' => $userData,
                'token' => $token,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json(['message' => 'Logged out successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to logout',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            $user = $request->user();
            
            // OPTIMIZATION: Use cached permission resolver
            $resolver = app(\App\Services\PermissionResolverService::class);
            $permissionSlugs = $resolver->getCachedPermissions($user);

            // OPTIMIZATION: Load only needed fields
            $userData = $user->load([
                'location:id,name,code,address',
                'roles:id,name,slug'
            ])->toArray();
            $userData['permissions'] = $permissionSlugs;

            return response()->json($userData);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve user information',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
