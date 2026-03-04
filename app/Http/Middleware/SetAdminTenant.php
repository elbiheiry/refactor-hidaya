<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SetAdminTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Only apply to admin routes
        if (!($request->is('admin') || $request->is('admin/*'))) {
            return $next($request);
        }

        // If admin is not authenticated, skip
        if (!Auth::guard('admin')->check()) {
            return $next($request);
        }

        $tenantId = null;

        // Check if tenant_id is in query string (for switching)
        if ($request->has('tenant_id')) {
            $tenantId = $request->query('tenant_id');
            session(['admin_tenant_id' => $tenantId]);
        } else {
            // Try to get from session
            $tenantId = session('admin_tenant_id');
        }

        // If still no tenant, get the default/first tenant
        if (!$tenantId) {
            $firstTenant = Tenant::first();
            if ($firstTenant) {
                $tenantId = $firstTenant->id;
                session(['admin_tenant_id' => $tenantId]);
            }
        }

        // Set the tenant globally
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if ($tenant) {
                app()->instance('tenant', $tenant);
                $request->attributes->set('tenant', $tenant);
            }
        }

        return $next($request);
    }
}
