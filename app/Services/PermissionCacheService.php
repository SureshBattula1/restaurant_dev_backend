<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class PermissionCacheService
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
     * Get cached permissions for a user
     *
     * @param User $user
     * @param callable $callback Callback to resolve permissions if not cached
     * @return array
     */
    public function get(User $user, callable $callback): array
    {
        $cacheKey = self::CACHE_PREFIX . $user->id;

        return Cache::remember($cacheKey, self::CACHE_TTL, $callback);
    }

    /**
     * Invalidate permission cache for a user
     *
     * @param int $userId
     * @return void
     */
    public function invalidate(int $userId): void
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
    public function invalidateForRole(int $roleId): void
    {
        $userIds = \DB::table('user_roles')
            ->where('role_id', $roleId)
            ->pluck('user_id')
            ->toArray();

        foreach ($userIds as $userId) {
            $this->invalidate($userId);
        }
    }

    /**
     * Invalidate permission cache for all users
     * Use with caution - only for major permission changes
     *
     * @return void
     */
    public function invalidateAll(): void
    {
        // Get all user IDs
        $userIds = \DB::table('users')->pluck('id')->toArray();

        foreach ($userIds as $userId) {
            $this->invalidate($userId);
        }
    }

    /**
     * Check if user has permission (cached)
     *
     * @param User $user
     * @param string $permission
     * @return bool
     */
    public function hasPermission(User $user, string $permission): bool
    {
        $resolver = app(PermissionResolverService::class);
        $permissions = $resolver->getCachedPermissions($user);
        
        return in_array($permission, $permissions);
    }
}

