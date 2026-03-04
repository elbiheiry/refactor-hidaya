<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DiagnosticTiming
{
    public function handle(Request $request, Closure $next)
    {
        $requestStart = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
        $middlewareStart = microtime(true);
        
        $response = $next($request);
        
        $middlewareEnd = microtime(true);
        
        // Add timing headers
        $response->headers->set('X-Request-Start-Time', number_format($requestStart, 6));
        $response->headers->set('X-Middleware-Time-Ms', number_format(($middlewareEnd - $middlewareStart) * 1000, 2));
        $response->headers->set('X-Total-Time-Ms', number_format(($middlewareEnd - $requestStart) * 1000, 2));
        
        // Diagnostic info - show current peak memory
        $response->headers->set('X-Memory-Peak-MB', number_format(memory_get_peak_usage(true) / 1024 / 1024, 2));
        $response->headers->set('X-Memory-Current-MB', number_format(memory_get_usage(true) / 1024 / 1024, 2));
        
        return $response;
    }
}
