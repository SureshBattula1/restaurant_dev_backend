<?php

namespace App\Traits;

use App\Models\Role;
use App\Models\Permission;
use App\Services\PermissionResolverService;

trait HasPermissions
{
    /**
     * Check if user has a specific permission
     * Uses new PermissionResolverService with caching and allow/deny support
     * 
     * @param string $permission Permission slug
     * @return bool
     */
    public function hasPermission($permission)
    {
        // Super admin check (unchanged)
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Use new resolver service (cached)
        $resolver = app(PermissionResolverService::class);
        $userPermissions = $resolver->getCachedPermissions($this);
        
        return in_array($permission, $userPermissions);
    }

    public function hasAnyPermission(array $permissions)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasRole($role)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (is_string($role)) {
            return $this->roles()->where('slug', $role)->exists();
        }

        if ($role instanceof Role) {
            return $this->roles()->where('roles.id', $role->id)->exists();
        }

        return false;
    }

    public function hasAnyRole(array $roles)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()->whereIn('slug', $roles)->exists();
    }

    public function isSuperAdmin()
    {
        return $this->roles()->where('slug', 'super-admin')->exists();
    }

    public function assignRole($role)
    {
        if (is_string($role)) {
            $role = Role::where('slug', $role)->firstOrFail();
        }

        if (!$this->roles()->where('roles.id', $role->id)->exists()) {
            $this->roles()->attach($role);
        }

        return $this;
    }

    public function removeRole($role)
    {
        if (is_string($role)) {
            $role = Role::where('slug', $role)->firstOrFail();
        }

        $this->roles()->detach($role);

        return $this;
    }

    /**
     * Assign permission to user (defaults to 'allow' type)
     * 
     * @param Permission|string $permission
     * @param string $type 'allow' or 'deny'
     * @return $this
     */
    public function assignPermission($permission, $type = 'allow')
    {
        if (is_string($permission)) {
            $permission = Permission::where('slug', $permission)->firstOrFail();
        }

        // Check if permission already exists with this type
        $exists = \DB::table('user_permissions')
            ->where('user_id', $this->id)
            ->where('permission_id', $permission->id)
            ->where('type', $type)
            ->exists();

        if (!$exists) {
            // Remove opposite type if exists
            \DB::table('user_permissions')
                ->where('user_id', $this->id)
                ->where('permission_id', $permission->id)
                ->where('type', $type === 'allow' ? 'deny' : 'allow')
                ->delete();

            // Add new permission with type
            \DB::table('user_permissions')->insert([
                'user_id' => $this->id,
                'permission_id' => $permission->id,
                'type' => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Invalidate cache
        $resolver = app(PermissionResolverService::class);
        $resolver->invalidateCache($this->id);

        return $this;
    }

    /**
     * Revoke permission from user (removes both allow and deny)
     * 
     * @param Permission|string $permission
     * @return $this
     */
    public function revokePermission($permission)
    {
        if (is_string($permission)) {
            $permission = Permission::where('slug', $permission)->firstOrFail();
        }

        // Remove both allow and deny permissions
        \DB::table('user_permissions')
            ->where('user_id', $this->id)
            ->where('permission_id', $permission->id)
            ->delete();

        // Invalidate cache
        $resolver = app(PermissionResolverService::class);
        $resolver->invalidateCache($this->id);

        return $this;
    }

    /**
     * Get all permissions for the user (from roles + allow - deny)
     * Returns collection of Permission models for backward compatibility
     */
    public function getAllPermissions()
    {
        // Use new resolver service to get permission slugs
        $resolver = app(PermissionResolverService::class);
        $permissionSlugs = $resolver->getCachedPermissions($this);
        
        // Return Permission models for backward compatibility
        return Permission::whereIn('slug', $permissionSlugs)->get();
    }
}

