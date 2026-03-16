<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\PermissionResolverService;
use App\Events\RolePermissionsChanged;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        try {
            $user = auth()->user();
            $query = Role::with(['permissions:id,name,slug,module'])
                ->select('id', 'name', 'slug', 'description', 'level', 'created_at', 'updated_at');

            if (!$user->isSuperAdmin()) {
                $query->assignableByUser($user);
            }

            $roles = $query->orderBy('level')->get();

            return response()->json($roles);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve roles',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = auth()->user();
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'slug' => 'required|string|unique:roles,slug',
                'description' => 'nullable|string',
                'level' => 'nullable|integer|min:1',
                'permission_ids' => 'sometimes|array',
                'permission_ids.*' => 'exists:permissions,id',
            ]);

            $level = isset($validated['level']) ? (int) $validated['level'] : 99;
            if (!$user->isSuperAdmin() && $level <= $user->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only create roles lower than your own.',
                ], 403);
            }

            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'level' => $level,
            ]);

            if (isset($validated['permission_ids'])) {
                $role->permissions()->sync($validated['permission_ids']);
                
                // Invalidate cache and fire event
                $resolver = app(PermissionResolverService::class);
                $resolver->invalidateCacheForRole($role->id);
                event(new RolePermissionsChanged($role->fresh()));
            }

            return response()->json([
                'message' => 'Role created successfully',
                'role' => $role->load('permissions'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create role',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = auth()->user();
            $role = Role::findOrFail($id);

            if (!$user->isSuperAdmin() && ($role->level === null || $role->level <= $user->getMaxRoleLevel())) {
                return response()->json([
                    'message' => 'You can only edit roles lower than your own.',
                ], 403);
            }

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'slug' => 'sometimes|string|unique:roles,slug,' . $id,
                'description' => 'nullable|string',
                'level' => 'nullable|integer|min:1',
                'permission_ids' => 'sometimes|array',
                'permission_ids.*' => 'exists:permissions,id',
            ]);

            $updateData = [
                'name' => $validated['name'] ?? $role->name,
                'slug' => $validated['slug'] ?? $role->slug,
                'description' => $validated['description'] ?? $role->description,
            ];
            if (array_key_exists('level', $validated)) {
                $newLevel = (int) $validated['level'];
                if (!$user->isSuperAdmin() && $newLevel <= $user->getMaxRoleLevel()) {
                    return response()->json([
                        'message' => 'You cannot set a role level equal to or above your own.',
                    ], 403);
                }
                $updateData['level'] = $newLevel;
            }
            $role->update($updateData);

            if (isset($validated['permission_ids'])) {
                $role->permissions()->sync($validated['permission_ids']);
                
                // Invalidate cache and fire event
                $resolver = app(PermissionResolverService::class);
                $resolver->invalidateCacheForRole($id);
                event(new RolePermissionsChanged($role->fresh()));
            }

            return response()->json([
                'message' => 'Role updated successfully',
                'role' => $role->fresh()->load('permissions'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Role not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update role',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getRolePermissions($id)
    {
        try {
            $role = Role::with('permissions')->findOrFail($id);
            $user = auth()->user();
            if (!$user->isSuperAdmin() && ($role->level === null || $role->level <= $user->getMaxRoleLevel())) {
                return response()->json([
                    'message' => 'You can only manage permissions for roles lower than your own.',
                ], 403);
            }

            return response()->json([
                'role' => $role,
                'permissions' => $role->permissions,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Role not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve role permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
