<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;

class SetTenant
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
        // Skip tenant check for admin routes - admins will have their own tenant context
        if ($request->is('admin') || $request->is('admin/*')) {
            return $next($request);
        }

        // For API routes, try to get tenant from query parameter or header
        if ($request->is('api/*')) {
            $tenantId = $request->query('tenant_id') ?? $request->header('X-Tenant-ID');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
                if ($tenant) {
                    app()->instance('tenant', $tenant);
                    return $next($request);
                }
            }

            // If no tenant specified, use the first available tenant
            try {
                $defaultTenant = Tenant::first();
                if ($defaultTenant) {
                    app()->instance('tenant', $defaultTenant);
                }
            } catch (\Exception $e) {
                // If tenant lookup fails, continue without tenant
            }
            return $next($request);
        }

        // For web routes, get tenant by domain
        $host = $request->getHost();
        $host = explode(':', $host)[0];

        $tenant = Tenant::getByUrl($host);

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        $request->attributes->set('tenant', $tenant);
        app()->instance('tenant', $tenant);

        return $next($request);
    }
}
