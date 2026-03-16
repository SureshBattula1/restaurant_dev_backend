<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global middleware to log slow requests and help identify bottlenecks
        $middleware->append(\App\Http\Middleware\RequestTimingMiddleware::class);

        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'location' => \App\Http\Middleware\CheckLocation::class,
            'pos.access' => \App\Http\Middleware\CheckPOSAccess::class,
            'log.activity' => \App\Http\Middleware\LogActivity::class,
            'no-cache' => \App\Http\Middleware\NoCache::class,
            'cache-control' => \App\Http\Middleware\CacheControl::class,
        ]);
        
        // Add cache-control middleware to API routes for optimal caching
        $middleware->append(\App\Http\Middleware\CacheControl::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
