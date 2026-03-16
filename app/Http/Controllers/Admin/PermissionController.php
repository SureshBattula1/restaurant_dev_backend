<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionResolverService;
use App\Events\RolePermissionsChanged;
use App\Events\UserPermissionsChanged;
use App\Observers\PermissionObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermissionController extends Controller
{
    /**
     * List all permissions grouped by module
     */
    public function index()
    {
        try {
            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                $permissions = Permission::orderBy('module')->orderBy('name')->get();
            } else {
                $allowedIds = $user->getAllPermissions()->pluck('id')->toArray();
                $permissions = Permission::whereIn('id', $allowedIds)->orderBy('module')->orderBy('name')->get();
            }

            // Group by module
            $grouped = $permissions->groupBy('module')->map(function ($items) {
                return $items->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'slug' => $permission->slug,
                        'description' => $permission->description,
                        'module' => $permission->module,
                    ];
                });
            });

            return response()->json([
                'permissions' => $permissions,
                'grouped' => $grouped,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new permission (Super Admin/Admin only)
     */
    public function store(Request $request)
    {
        try {
            $user = auth()->user();
            
            if (!$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized. You do not have permission to create permissions.'], 403);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'slug' => 'required|string|unique:permissions,slug',
                'description' => 'nullable|string',
                'module' => 'required|string|max:255',
            ]);

            $permission = Permission::create($validated);

            return response()->json([
                'message' => 'Permission created successfully',
                'permission' => $permission,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create permission',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update a permission (Super Admin/Admin only)
     */
    public function update(Request $request, $id)
    {
        try {
            $user = auth()->user();
            
            if (!$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized. You do not have permission to update permissions.'], 403);
            }

            $permission = Permission::findOrFail($id);

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'slug' => 'sometimes|string|unique:permissions,slug,' . $id,
                'description' => 'nullable|string',
                'module' => 'sometimes|string|max:255',
            ]);

            $permission->update($validated);

            return response()->json([
                'message' => 'Permission updated successfully',
                'permission' => $permission->fresh(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Permission not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update permission',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Assign permissions to a role
     */
    public function assignToRole(Request $request, $roleId)
    {
        try {
            $user = auth()->user();
            
            if (!$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized. You do not have permission to assign permissions.'], 403);
            }

            $role = Role::findOrFail($roleId);

            if (!$user->isSuperAdmin() && ($role->level === null || $role->level <= $user->getMaxRoleLevel())) {
                return response()->json([
                    'message' => 'You can only manage permissions for roles lower than your own.',
                ], 403);
            }

            $validated = $request->validate([
                'permission_ids' => 'required|array',
                'permission_ids.*' => 'exists:permissions,id',
            ]);

            if ($user->isSuperAdmin()) {
                $role->permissions()->sync($validated['permission_ids']);
            } else {
                $allowedIds = $user->getAllPermissions()->pluck('id')->toArray();
                foreach ($validated['permission_ids'] as $permissionId) {
                    if (!in_array($permissionId, $allowedIds)) {
                        return response()->json([
                            'message' => 'You can only assign permissions you have.',
                        ], 403);
                    }
                }
                $currentRoleIds = $role->permissions()->pluck('id')->toArray();
                $keepIds = array_values(array_filter($currentRoleIds, fn($id) => !in_array($id, $allowedIds)));
                $requestedAllowed = array_values(array_filter($validated['permission_ids'], fn($id) => in_array($id, $allowedIds)));
                $finalIds = array_values(array_unique(array_merge($keepIds, $requestedAllowed)));
                $role->permissions()->sync($finalIds);
            }

            // Invalidate cache and fire event
            $resolver = app(PermissionResolverService::class);
            $resolver->invalidateCacheForRole($roleId);
            event(new RolePermissionsChanged($role->fresh()));

            return response()->json([
                'message' => 'Permissions assigned to role successfully',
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
                'message' => 'Failed to assign permissions to role',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Assign permissions to a user
     */
    public function assignToUser(Request $request, $userId)
    {
        try {
            $user = auth()->user();
            
            if (!$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized. You do not have permission to assign permissions.'], 403);
            }

            $targetUser = User::findOrFail($userId);

            if (!$user->isSuperAdmin() && $targetUser->getMaxRoleLevel() < $user->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only manage permissions for users with roles at or below your own.',
                ], 403);
            }

            // Support both old format (permission_ids) and new format (permissions with type)
            if ($request->has('permission_ids')) {
                // Old format - backward compatibility
                $validated = $request->validate([
                    'permission_ids' => 'required|array',
                    'permission_ids.*' => 'exists:permissions,id',
                ]);

                // Convert to new format (all as 'allow')
                $permissionsData = [];
                foreach ($validated['permission_ids'] as $permissionId) {
                    $permissionsData[$permissionId] = ['type' => 'allow'];
                }
            } else {
                // New format with allow/deny
                $validated = $request->validate([
                    'permissions' => 'required|array',
                    'permissions.*.permission_id' => 'required|exists:permissions,id',
                    'permissions.*.type' => 'required|in:allow,deny',
                ]);

                // Handle new format with allow/deny
                $permissionsData = [];
                foreach ($validated['permissions'] as $perm) {
                    $permissionsData[$perm['permission_id']] = ['type' => $perm['type']];
                }
            }

            if (!$user->isSuperAdmin()) {
                $allowedIds = $user->getAllPermissions()->pluck('id')->toArray();
                foreach (array_keys($permissionsData) as $permissionId) {
                    if (!in_array($permissionId, $allowedIds)) {
                        return response()->json([
                            'message' => 'You can only assign permissions you have.',
                        ], 403);
                    }
                }
                $permissionsData = array_intersect_key($permissionsData, array_flip($allowedIds));
            }

            // Sync permissions with type
            DB::table('user_permissions')
                ->where('user_id', $userId)
                ->delete();

            foreach ($permissionsData as $permissionId => $data) {
                DB::table('user_permissions')->insert([
                    'user_id' => $userId,
                    'permission_id' => $permissionId,
                    'type' => $data['type'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Invalidate cache and fire event
            $resolver = app(PermissionResolverService::class);
            $resolver->invalidateCache($userId);
            event(new UserPermissionsChanged($targetUser->fresh()));

            return response()->json([
                'message' => 'Permissions assigned to user successfully',
                'user' => $targetUser->fresh()->load('permissions'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to assign permissions to user',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Revoke permissions from a user
     */
    public function revokeFromUser(Request $request, $userId)
    {
        try {
            $user = auth()->user();
            
            if (!$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized. You do not have permission to revoke permissions.'], 403);
            }

            $targetUser = User::findOrFail($userId);

            if (!$user->isSuperAdmin() && $targetUser->getMaxRoleLevel() < $user->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only revoke permissions for users with roles at or below your own.',
                ], 403);
            }

            $validated = $request->validate([
                'permission_ids' => 'required|array',
                'permission_ids.*' => 'exists:permissions,id',
            ]);

            // Remove permissions (both allow and deny)
            DB::table('user_permissions')
                ->where('user_id', $userId)
                ->whereIn('permission_id', $validated['permission_ids'])
                ->delete();

            // Invalidate cache and fire event
            $resolver = app(PermissionResolverService::class);
            $resolver->invalidateCache($userId);
            event(new UserPermissionsChanged($targetUser->fresh()));

            return response()->json([
                'message' => 'Permissions revoked from user successfully',
                'user' => $targetUser->fresh()->load('permissions'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to revoke permissions from user',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get all permissions for a user (role + individual)
     */
    public function getUserPermissions($userId)
    {
        try {
            $user = auth()->user();
            
            if ($user->id != $userId && !$user->hasPermission('admin.permission.manage')) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }

            $targetUser = User::with(['roles.permissions', 'permissions'])->findOrFail($userId);

            if ($user->id != $userId && !$user->isSuperAdmin() && $targetUser->getMaxRoleLevel() < $user->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only view permissions for users with roles at or below your own.',
                ], 403);
            }

            $allPermissions = $targetUser->getAllPermissions();

            return response()->json([
                'user_id' => $targetUser->id,
                'role_permissions' => $targetUser->roles->pluck('permissions')->flatten()->unique('id')->values(),
                'user_permissions' => $targetUser->permissions,
                'all_permissions' => $allPermissions,
                'permission_slugs' => $allPermissions->pluck('slug')->toArray(),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve user permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get permissions for a role
     */
    public function getRolePermissions($roleId)
    {
        try {
            $user = auth()->user();
            $role = Role::with('permissions')->findOrFail($roleId);

            if (!$user->isSuperAdmin() && ($role->level === null || $role->level <= $user->getMaxRoleLevel())) {
                return response()->json([
                    'message' => 'You can only view permissions for roles lower than your own.',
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
