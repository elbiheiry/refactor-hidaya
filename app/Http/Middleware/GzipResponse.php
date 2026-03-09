<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class GzipResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (
            function_exists('gzencode') &&
            $response->getStatusCode() === 200
        ) {
            $content = $response->getContent();
            if ($content !== false && strlen($content) > 860) {
                $compressed = gzencode($content, 6);
                if ($compressed !== false) {
                    $response->setContent($compressed);
                    $response->headers->set('Content-Encoding', 'gzip');
                    $response->headers->set('Content-Length', strlen($compressed));
                    $response->headers->remove('Transfer-Encoding');
                }
            }
        }

        return $response;
    }
}
