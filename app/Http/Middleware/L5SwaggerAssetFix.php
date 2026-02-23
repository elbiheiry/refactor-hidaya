<?php

namespace App\Http\Middleware;

use Closure;

class L5SwaggerAssetFix
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Copy route parameters to request offsets for L5-Swagger asset controller
        if ($request->route()) {
            $parameters = $request->route()->parameters();
            foreach ($parameters as $key => $value) {
                if (!$request->offsetExists($key)) {
                    $request->offsetSet($key, $value);
                }
            }
        }

        // Ensure 'asset' parameter is available from the path
        if ($request->route() && $request->route()->hasParameter('asset')) {
            $asset = $request->route('asset');
            if ($asset && !$request->offsetExists('asset')) {
                $request->offsetSet('asset', $asset);
            }
        }

        return $next($request);
    }
}
