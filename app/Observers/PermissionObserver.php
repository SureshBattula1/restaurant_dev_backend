<?php

namespace App\Observers;

use App\Services\PermissionResolverService;
use App\Events\RolePermissionsChanged;
use App\Events\UserPermissionsChanged;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PermissionObserver
{
    protected $resolver;

    public function __construct(PermissionResolverService $resolver)
    {
        $this->resolver = $resolver;
    }

    /**
     * Handle role permissions being synced/updated
     */
    public function handleRolePermissionsSynced($roleId)
    {
        $role = Role::find($roleId);
        if ($role) {
            // Invalidate cache for all users with this role
            $this->resolver->invalidateCacheForRole($roleId);
            
            // Fire event for real-time updates
            event(new RolePermissionsChanged($role));
        }
    }

    /**
     * Handle user permissions being synced/updated
     */
    public function handleUserPermissionsSynced($userId)
    {
        $user = User::find($userId);
        if ($user) {
            // Invalidate cache for this user
            $this->resolver->invalidateCache($userId);
            
            // Fire event for real-time updates
            event(new UserPermissionsChanged($user));
        }
    }

    /**
     * Handle user roles being synced/updated
     */
    public function handleUserRolesSynced($userId)
    {
        $user = User::find($userId);
        if ($user) {
            // Invalidate cache for this user
            $this->resolver->invalidateCache($userId);
            
            // Fire event for real-time updates
            event(new UserPermissionsChanged($user));
        }
    }
}
