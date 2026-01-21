<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {
        // Handle admin guard
        if ($guard === 'admin' && Auth::guard($guard)->check()) {
            return redirect()->route('admin.dashboard');
        }

        // Handle web guard (users)
        if (Auth::guard($guard)->check()) {
            if (Auth::user()->role_id == '5') {
                return redirect('/internship');
            } else if (Auth::user()->role_id == '2' || Auth::user()->role_id == 3) {
                return redirect('/subadmin');
            } else {
                return redirect('/admin');
            }
        }
        return $next($request);
    }
}
