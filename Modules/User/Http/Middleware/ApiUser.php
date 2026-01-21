<?php

namespace Modules\User\Http\Middleware;

use Closure;
use Modules\Common\Entities\ApiLogs;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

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
        if (! in_array($request->route()->uri(), ['api/api-log', 'api/cron-push-notify'])) {
            ApiLogs::create([
                'user_id' => Auth::id() ?? '0',
                'uri' => $request->route()->uri(),
                'request' => $request->all(),
            ]);
        }

        return $next($request);
    }
}
