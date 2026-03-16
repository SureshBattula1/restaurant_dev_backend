<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestTimingMiddleware
{
    /**
     * Log slow requests to help identify performance bottlenecks.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        /** @var \Symfony\Component\HttpFoundation\Response $response */
        $response = $next($request);

        $durationMs = (microtime(true) - $start) * 1000;

        // Only log noticeably slow requests to avoid log noise.
        if ($durationMs > 300) {
            Log::info('Slow request', [
                'uri'      => $request->getRequestUri(),
                'method'   => $request->getMethod(),
                'status'   => $response->getStatusCode(),
                'duration_ms' => round($durationMs, 1),
                'ip'       => $request->ip(),
                'user_id'  => optional($request->user())->id,
            ]);
        }

        return $response;
    }
}


