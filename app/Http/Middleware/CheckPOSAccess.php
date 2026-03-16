<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPOSAccess
{
    /**
     * Handle an incoming request.
     * Only super-admin and admin roles can access POS
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = auth()->user();

        // Check if user has super-admin or admin role
        if (!$user->hasAnyRole(['super-admin', 'admin'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthorized. Only administrators can access POS.'
                ], 403);
            }

            abort(403, 'Unauthorized. Only administrators can access POS.');
        }

        return $next($request);
    }
}




