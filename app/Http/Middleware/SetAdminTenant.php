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

        // Switch tenant context only from full-page navigation query params used by
        // the header switcher. Ignore AJAX/JSON requests because many screens use
        // tenant_id in background requests for form-dependent data loading.
        $isTenantSwitcherRequest = $request->query->has('tenant_id')
            && !$request->ajax()
            && !$request->expectsJson()
            && !$request->wantsJson();

        if ($isTenantSwitcherRequest) {
            $tenantId = $request->query('tenant_id');
            session(['admin_tenant_id' => $tenantId]);
        } else {
            // Try to get from session
            $tenantId = session('admin_tenant_id');
        }

        // Ensure requested/session tenant is active.
        if ($tenantId) {
            $activeTenantExists = Tenant::query()
                ->where('status', 1)
                ->where('id', $tenantId)
                ->exists();

            if (!$activeTenantExists) {
                $tenantId = null;
                session()->forget('admin_tenant_id');
            }
        }

        // If still no tenant, get the default/first tenant
        if (!$tenantId) {
            $firstTenant = Tenant::query()->where('status', 1)->first();
            if ($firstTenant) {
                $tenantId = $firstTenant->id;
                session(['admin_tenant_id' => $tenantId]);
            }
        }

        // Set the tenant globally
        if ($tenantId) {
            $tenant = Tenant::query()->where('status', 1)->find($tenantId);
            if ($tenant) {
                app()->instance('tenant', $tenant);
                $request->attributes->set('tenant', $tenant);
            }
        }

        return $next($request);
    }
}
