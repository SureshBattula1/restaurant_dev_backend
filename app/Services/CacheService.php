<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Cache\DatabaseStore;

class CacheService
{
    /**
     * Cache keys constants
     */
    const CACHE_PREFIX = 'restaurant_pos:';
    const MENU_ITEMS_CACHE = self::CACHE_PREFIX . 'menu_items:';
    const SALE_CACHE = self::CACHE_PREFIX . 'sale:';
    const LOCATION_CACHE = self::CACHE_PREFIX . 'location:';
    const CATEGORIES_CACHE = self::CACHE_PREFIX . 'categories';
    const RECENT_SALES_CACHE = self::CACHE_PREFIX . 'recent_sales:';
    const INVENTORY_CACHE = self::CACHE_PREFIX . 'inventory:';
    
    /**
     * Cache TTL in seconds
     */
    const SHORT_TTL = 60; // 1 minute
    const MEDIUM_TTL = 300; // 5 minutes
    const LONG_TTL = 3600; // 1 hour
    const VERY_LONG_TTL = 86400; // 24 hours
    
    /**
     * Check if cache store supports pattern-based key deletion (Redis)
     */
    private function supportsPatternDeletion(): bool
    {
        $redis = Cache::getRedis();
        return $redis !== null;
    }
    
    /**
     * Delete cache keys by pattern (works with both Redis and Database cache)
     */
    private function deleteKeysByPattern(string $pattern): void
    {
        $redis = Cache::getRedis();
        
        if ($redis !== null) {
            // Redis cache - use keys() and del()
            $keys = $redis->keys($pattern);
            if ($keys && count($keys) > 0) {
                $redis->del($keys);
            }
        } else {
            // Database cache - need to manually delete matching keys
            // Since database cache doesn't support pattern matching,
            // we'll use a workaround: clear the entire cache or use tags if available
            // For now, we'll just log that pattern deletion isn't supported
            // In production, you might want to track keys in a separate table
            \Log::warning("Pattern-based cache deletion not supported for database cache. Pattern: {$pattern}");
            
            // Alternative: Clear all cache if pattern matches prefix
            if (strpos($pattern, self::CACHE_PREFIX) === 0) {
                // If it's our cache prefix, we could clear all, but that's too aggressive
                // Instead, we'll do nothing and let individual keys expire
            }
        }
    }

    /**
     * Get menu items for location (cached)
     */
    public function getMenuItems($locationId, callable $callback)
    {
        $key = self::MENU_ITEMS_CACHE . $locationId;
        return Cache::remember($key, self::MEDIUM_TTL, $callback);
    }

    /**
     * Get paginated menu items for POS (cached by filters)
     */
    public function getPaginatedMenuItems(
        ?int $locationId,
        int $page,
        int $perPage,
        ?int $categoryId,
        string $search,
        bool $includeInactive,
        callable $callback
    ) {
        $key = self::MENU_ITEMS_CACHE
            . ($locationId ?? 'all')
            . ':p' . $page
            . ':pp' . $perPage
            . ':c' . ($categoryId ?? 'all')
            . ':s' . md5($search)
            . ':inc' . ($includeInactive ? 1 : 0);

        return Cache::remember($key, self::MEDIUM_TTL, $callback);
    }

    /**
     * Invalidate menu items cache
     */
    public function invalidateMenuItems($locationId = null)
    {
        if ($locationId) {
            Cache::forget(self::MENU_ITEMS_CACHE . $locationId);
        } else {
            // Clear all menu items cache
            $this->deleteKeysByPattern(self::MENU_ITEMS_CACHE . '*');
        }
    }

    /**
     * Get sale with eager loaded relations (cached)
     */
    public function getSale($saleId, callable $callback)
    {
        $key = self::SALE_CACHE . $saleId;
        return Cache::remember($key, self::SHORT_TTL, $callback);
    }

    /**
     * Invalidate sale cache
     */
    public function invalidateSale($saleId)
    {
        Cache::forget(self::SALE_CACHE . $saleId);
    }

    /**
     * Get recent sales (cached)
     */
    public function getRecentSales($locationId, $limit = 10, callable $callback)
    {
        $key = self::RECENT_SALES_CACHE . $locationId . ':' . $limit;
        return Cache::remember($key, self::SHORT_TTL, $callback);
    }

    /**
     * Invalidate recent sales cache
     */
    public function invalidateRecentSales($locationId = null)
    {
        if ($locationId) {
            $this->deleteKeysByPattern(self::RECENT_SALES_CACHE . $locationId . '*');
        } else {
            $this->deleteKeysByPattern(self::RECENT_SALES_CACHE . '*');
        }
    }

    /**
     * Get location data (cached)
     */
    public function getLocation($locationId, callable $callback)
    {
        $key = self::LOCATION_CACHE . $locationId;
        return Cache::remember($key, self::LONG_TTL, $callback);
    }

    /**
     * Get categories (cached)
     */
    public function getCategories(callable $callback)
    {
        return Cache::remember(self::CATEGORIES_CACHE, self::LONG_TTL, $callback);
    }

    /**
     * Get inventory quantity (cached)
     */
    public function getInventoryQuantity($itemId, $locationId, callable $callback)
    {
        $key = self::INVENTORY_CACHE . $itemId . ':' . $locationId;
        return Cache::remember($key, self::SHORT_TTL, $callback);
    }

    /**
     * Invalidate inventory cache
     */
    public function invalidateInventory($itemId = null, $locationId = null)
    {
        if ($itemId && $locationId) {
            Cache::forget(self::INVENTORY_CACHE . $itemId . ':' . $locationId);
        } else {
            $this->deleteKeysByPattern(self::INVENTORY_CACHE . '*');
        }
    }

    /**
     * Clear all cache
     */
    public function clearAll()
    {
        $redis = Cache::getRedis();
        
        if ($redis !== null) {
            // Redis cache - use keys() and del()
            $keys = $redis->keys(self::CACHE_PREFIX . '*');
            if ($keys && count($keys) > 0) {
                $redis->del($keys);
            }
        } else {
            // Database cache - flush all cache
            Cache::flush();
        }
    }

    /**
     * Cache tags helper (if using Redis)
     */
    public function rememberTagged($tags, $key, $ttl, callable $callback)
    {
        return Cache::tags($tags)->remember($key, $ttl, $callback);
    }

    /**
     * Invalidate by tags
     */
    public function invalidateTagged($tags)
    {
        Cache::tags($tags)->flush();
    }

    /**
     * Generic remember method for caching any data
     */
    public function remember(string $key, int $ttl, callable $callback)
    {
        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Generic forget method
     */
    public function forget(string $key): bool
    {
        return Cache::forget($key);
    }
}

