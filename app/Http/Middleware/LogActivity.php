<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Log only for authenticated users and non-GET requests
        if (auth()->check() && !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'])) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => strtolower($request->method()),
                'model_type' => $request->path(),
                'model_id' => null,
                'description' => $request->method() . ' ' . $request->path(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return $response;
    }
}




