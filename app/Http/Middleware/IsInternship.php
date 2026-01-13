<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\{Auth, Session};

class IsInternship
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

        if (Auth::user() && Auth::user()->userType->user_type == '5') {
            return $next($request);
        }
        if (((Auth::user() && Auth::user()->userType->user_type == '5'))  && Auth::user()->is_sub_admin == 1) {

            if (Auth::user()->is_default_password == 1) {
                if ($request->path() == "internship/profile" || $request->path() == "internship/change_password" || $request->path() == "intersnhip/updateProfile") {
                    return $next($request);
                } else {
                    session()->flash('alert-danger', 'Please change your defualt password.');
                    return redirect()->intended('/internship/profile');
                }
            } else {
                return $next($request);
            }
        }
        return redirect('/');
    }
}
