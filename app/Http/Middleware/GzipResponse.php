<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as PlainResponse;

class GzipResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!function_exists('gzencode') || $response->getStatusCode() !== 200) {
            return $response;
        }

        $content = $response->getContent();

        if ($content === false || strlen($content) <= 860) {
            return $response;
        }

        $compressed = gzencode($content, 6);

        if ($compressed === false) {
            return $response;
        }

        // Build a plain Response to avoid JsonResponse::setContent() re-encoding binary data
        $headers = $response->headers->all();
        unset($headers['transfer-encoding']);

        $newResponse = new PlainResponse($compressed, 200, $headers);
        $newResponse->headers->set('Content-Encoding', 'gzip');
        $newResponse->headers->set('Content-Length', (string) strlen($compressed));

        return $newResponse;
    }
}
