<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository interfaces to implementations
        // Example:
        // $this->app->bind(
        //     \App\Repositories\Contracts\SaleRepositoryInterface::class,
        //     \App\Repositories\Eloquent\SaleRepository::class
        // );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}




