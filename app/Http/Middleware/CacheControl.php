<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CacheControl
{
    /**
     * Handle an incoming request.
     * Set appropriate cache headers based on endpoint type
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only set cache headers for GET requests
        if ($request->isMethod('GET')) {
            $path = $request->path();
            
            // Static/semi-static data - cache for 5 minutes
            if (str_contains($path, 'categories') || 
                str_contains($path, 'locations') ||
                str_contains($path, 'permissions') ||
                str_contains($path, 'roles')) {
                $response->headers->set('Cache-Control', 'public, max-age=300'); // 5 minutes
                $response->headers->set('Expires', gmdate('D, d M Y H:i:s', time() + 300) . ' GMT');
            }
            // Menu items - cache for 2 minutes (changes less frequently)
            elseif (str_contains($path, 'menu-items') || str_contains($path, 'pos/menu-items')) {
                $response->headers->set('Cache-Control', 'public, max-age=120'); // 2 minutes
                $response->headers->set('Expires', gmdate('D, d M Y H:i:s', time() + 120) . ' GMT');
            }
            // Dynamic data - short cache (30 seconds) or no cache
            elseif (str_contains($path, 'sales') || 
                    str_contains($path, 'dashboard') ||
                    str_contains($path, 'orders') ||
                    str_contains($path, 'stock')) {
                $response->headers->set('Cache-Control', 'private, max-age=30, must-revalidate'); // 30 seconds
            }
            // User-specific data - no cache
            elseif (str_contains($path, 'me') || str_contains($path, 'user')) {
                $response->headers->set('Cache-Control', 'private, no-cache, must-revalidate');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', '0');
            }
            // Default: short cache for API responses
            else {
                $response->headers->set('Cache-Control', 'private, max-age=60'); // 1 minute
            }
        } else {
            // POST/PUT/DELETE - no cache
            $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}

