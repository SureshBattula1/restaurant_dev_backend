<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLocation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user || !$user->location_id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No location assigned'], 403);
            }

            abort(403, 'No location assigned to user');
        }

        // Set location in request for easy access
        $request->merge(['location_id' => $user->location_id]);

        return $next($request);
    }
}




