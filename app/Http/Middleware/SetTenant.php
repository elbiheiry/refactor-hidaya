<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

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
        // API requests are the hottest path. Handle them first to avoid unrelated
        // web checks and to isolate tenant lookup timing.
        if ($request->is('api/*')) {
            $tenantId = $request->query('tenant_id')
                ?? $request->header('X-Tenant-ID')
                ?? $request->header('tenant_id')
                ?? null;

            if ($tenantId !== null && $tenantId !== '') {
                $tenant = Cache::remember('tenant_by_id_' . $tenantId, now()->addMinutes(10), function () use ($tenantId) {
                    return Tenant::query()->where('status', 1)->find($tenantId);
                });

                if ($tenant) {
                    $request->attributes->set('tenant', $tenant);
                    app()->instance('tenant', $tenant);
                }
            }

            return $next($request);
        }

        $telescopePath = trim((string) config('telescope.path', 'telescope'), '/');

        // Livewire endpoints are outside the admin prefix; keep them reachable and
        // restore admin tenant context from session when available.
        if ($request->is('livewire/*') || $request->is('*/livewire/*')) {
            $tenantId = session('admin_tenant_id');

            if (!$tenantId && Auth::guard('admin')->check()) {
                $firstTenant = Tenant::query()->where('status', 1)->first();
                if ($firstTenant) {
                    $tenantId = $firstTenant->id;
                    session(['admin_tenant_id' => $tenantId]);
                }
            }

            if ($tenantId) {
                $tenant = Tenant::query()->where('status', 1)->find($tenantId);
                if ($tenant) {
                    $request->attributes->set('tenant', $tenant);
                    app()->instance('tenant', $tenant);
                }
            }

            return $next($request);
        }

        // Allow Telescope to run without tenant domain matching.
        if ($request->is($telescopePath) || $request->is($telescopePath . '/*')) {
            return $next($request);
        }

        // Skip tenant check for admin routes - admins will have their own tenant context
        if ($request->is('admin') || $request->is('admin/*')) {
            return $next($request);
        }

        // Allow selected public/utility web routes without tenant domain matching.
        $tenantBypassRoutes = [
            'all-cache-clear',
            'support',
            'about-us',
            'privacy-policy',
            'terms-and-condition',
            'terms-and-conditions',
            'faq',
            'lang-change',
            'app',
            'app/*',
            '.well-known/apple-app-site-association',
            '.well-known/assetlinks.json',
            'app-ads.txt',
            'password/reset',
            'password/reset/*',
            'password/email',
            'password-changed',
        ];

        foreach ($tenantBypassRoutes as $routePattern) {
            if ($request->is($routePattern)) {
                return $next($request);
            }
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
