<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionResolverService
{
    /**
     * Cache key prefix for user permissions
     */
    private const CACHE_PREFIX = 'user_permissions:';
    
    /**
     * Cache TTL in seconds (1 hour)
     */
    private const CACHE_TTL = 3600;

    /**
     * Resolve all permissions for a user
     * Formula: (Role Permissions + User Allow Permissions) - User Deny Permissions
     *
     * @param User $user
     * @return array Array of permission slugs
     */
    public function resolveUserPermissions(User $user): array
    {
        // Super admin has all permissions
        if ($user->isSuperAdmin()) {
            return $this->getAllPermissionSlugs();
        }

        // Get permissions from roles
        $rolePermissions = $this->getRolePermissions($user);
        
        // Get user allow permissions
        $userAllowPermissions = $this->getUserAllowPermissions($user);
        
        // Get user deny permissions
        $userDenyPermissions = $this->getUserDenyPermissions($user);
        
        // Resolve: (Role + Allow) - Deny
        $finalPermissions = array_merge($rolePermissions, $userAllowPermissions);
        $finalPermissions = array_diff($finalPermissions, $userDenyPermissions);
        
        return array_values(array_unique($finalPermissions));
    }

    /**
     * Get cached permissions for a user
     *
     * @param User $user
     * @return array
     */
    public function getCachedPermissions(User $user): array
    {
        $cacheKey = self::CACHE_PREFIX . $user->id;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user) {
            return $this->resolveUserPermissions($user);
        });
    }

    /**
     * Invalidate permission cache for a user
     *
     * @param int $userId
     * @return void
     */
    public function invalidateCache(int $userId): void
    {
        $cacheKey = self::CACHE_PREFIX . $userId;
        Cache::forget($cacheKey);
    }

    /**
     * Invalidate permission cache for all users with a specific role
     *
     * @param int $roleId
     * @return void
     */
    public function invalidateCacheForRole(int $roleId): void
    {
        $userIds = DB::table('user_roles')
            ->where('role_id', $roleId)
            ->pluck('user_id')
            ->toArray();

        foreach ($userIds as $userId) {
            $this->invalidateCache($userId);
        }
    }

    /**
     * Get permissions from user's roles
     *
     * @param User $user
     * @return array
     */
    private function getRolePermissions(User $user): array
    {
        return DB::table('role_permissions')
            ->join('user_roles', 'role_permissions.role_id', '=', 'user_roles.role_id')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('user_roles.user_id', $user->id)
            ->pluck('permissions.slug')
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Get user's allow permissions
     *
     * @param User $user
     * @return array
     */
    private function getUserAllowPermissions(User $user): array
    {
        return DB::table('user_permissions')
            ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
            ->where('user_permissions.user_id', $user->id)
            ->where('user_permissions.type', 'allow')
            ->pluck('permissions.slug')
            ->toArray();
    }

    /**
     * Get user's deny permissions
     *
     * @param User $user
     * @return array
     */
    private function getUserDenyPermissions(User $user): array
    {
        return DB::table('user_permissions')
            ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
            ->where('user_permissions.user_id', $user->id)
            ->where('user_permissions.type', 'deny')
            ->pluck('permissions.slug')
            ->toArray();
    }

    /**
     * Get all permission slugs (for super admin)
     *
     * @return array
     */
    private function getAllPermissionSlugs(): array
    {
        return Cache::remember('all_permission_slugs', self::CACHE_TTL, function () {
            return DB::table('permissions')
                ->pluck('slug')
                ->toArray();
        });
    }
}

