<?php

namespace Modules\Admin\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Admin\Http\Requests\LoginRequest;
use Modules\Admin\Services\AdminService;

class AuthController extends Controller
{
    public function __construct(private readonly AdminService $service) {}

    /**
     * Show the login form
     * @return Renderable
     */
    public function showLoginForm()
    {
        if (auth()->guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.login');
    }

    /**
     * Handle admin login
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(LoginRequest $request)
    {
        $result = $this->service->login(
            $request->input('email'),
            $request->input('password'),
            $request->filled('remember')
        );

        if ($result === 'inactive') {
            return back()->with('error', 'Your account has been deactivated.');
        }

        if ($result === 'failed') {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->withInput($request->only('email', 'remember'));
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Welcome back, ' . auth()->guard('admin')->user()->name);
    }

    /**
     * Handle admin logout
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        $this->service->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Show admin dashboard
     * @return Renderable
     */
    public function dashboard()
    {
        return view('admin::dashboard');
    }
}
