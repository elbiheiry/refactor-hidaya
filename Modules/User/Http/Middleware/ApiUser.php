<?php

namespace Modules\User\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;

class ApiUser
{
    public function __construct()
    {
        if (request('lang'))
            App::setLocale(request('lang'));
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        return $next($request);
    }
}
