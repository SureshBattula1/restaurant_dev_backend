<?php

namespace App\Cache;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Cache\Repository;

class DatabaseCacheRepository extends Repository
{
    /**
     * Override the getRedis method to prevent errors when using database cache.
     * This method is called by Laravel's queue system and rate limiter
     * when they try to use Redis-specific atomic operations.
     * 
     * @return \Illuminate\Redis\Connections\Connection|null
     */
    public function getRedis()
    {
        $store = $this->store;
        
        // If store is DatabaseStore, return null instead of calling getRedis()
        // This prevents "Call to undefined method" errors
        if ($store instanceof DatabaseStore) {
            return null;
        }
        
        // For Redis stores, try to get Redis connection if method exists
        if (method_exists($store, 'getRedis')) {
            return $store->getRedis();
        }
        
        return null;
    }
    
    /**
     * Override increment to work with database cache
     */
    public function increment($key, $value = 1)
    {
        return $this->store->increment($key, $value);
    }
    
    /**
     * Override decrement to work with database cache
     */
    public function decrement($key, $value = 1)
    {
        return $this->store->decrement($key, $value);
    }
}

