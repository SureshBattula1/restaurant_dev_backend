<?php

namespace App\Providers;

use App\Models\Location;
use App\Observers\LocationObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Cache;
use App\Cache\DatabaseCacheRepository;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Eloquent\SaleRepository;
use App\Repositories\Eloquent\InventoryRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind repository interfaces
        $this->app->bind(SaleRepositoryInterface::class, function ($app) {
            return new SaleRepository(new \App\Models\Sale());
        });

        $this->app->bind(InventoryRepositoryInterface::class, function ($app) {
            return new InventoryRepository(new \App\Models\Item());
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Location::observe(LocationObserver::class);

        // Fix for "Call to undefined method DatabaseStore::getRedis()" error
        // Extend the database cache driver to use our custom repository that handles getRedis()
        if (config('cache.default') === 'database') {
            Cache::extend('database', function ($app, $config) {
                $connection = $app['db']->connection($config['connection'] ?? null);
                $store = new \Illuminate\Cache\DatabaseStore(
                    $connection,
                    $config['table'] ?? 'cache',
                    $config['prefix'] ?? ''
                );
                return new DatabaseCacheRepository($store);
            });
        }
    }
}
