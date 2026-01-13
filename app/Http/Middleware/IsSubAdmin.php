<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\{Auth, Session};

class IsSubAdmin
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

        if (Session::has('lang-type')) {
            app()->setLocale(Session::get('lang-type'));
        } else {
            Session::put('lang-type', 'en');
        }
        if (Auth::user() && Auth::user()->userType->user_type == '2') {
            return $next($request);
        }
        if (((Auth::user() && Auth::user()->userType->user_type == '2') || (Auth::user() && Auth::user()->userType->user_type == '3'))  && Auth::user()->is_sub_admin == 1) {

            if (Auth::user()->is_default_password == 1) {
                if ($request->path() == "subadmin/profile" || $request->path() == "subadmin/change_password" || $request->path() == "subadmin/updateProfile") {
                    return $next($request);
                } else {
                    session()->flash('alert-danger', 'Please change your defualt password.');
                    return redirect()->intended('/subadmin/profile');
                }
            } else {
                return $next($request);
            }
        }

        return redirect('/');
    }
}
