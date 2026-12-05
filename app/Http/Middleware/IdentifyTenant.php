<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    /**
     * Handle an incoming request and identify the active tenant.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = null;
        $tenantManager = app(TenantManager::class);

        // 1. Primary Authority: If an authenticated user is logged in with a tenant_id, ALWAYS use their tenant!
        // This guarantees medicines, batches, and all inventory data strictly match the logged in user's tenant.
        $user = $request->user('api') ?? $request->user('admin-api') ?? $request->user() ?? auth('api')->user();
        if ($user && ! empty($user->tenant_id)) {
            $tenant = $user->relationLoaded('tenant') && $user->tenant
                ? $user->tenant
                : Tenant::find($user->tenant_id);
        }

        // 2. Fallback for unauthenticated requests or global administrators without tenant_id:
        // Check for X-Tenant-ID or X-Tenant header
        if (! $tenant) {
            $headerValue = $request->header('X-Tenant-ID') ?? $request->header('X-Tenant');
            if ($headerValue) {
                $tenant = is_numeric($headerValue)
                    ? Tenant::find($headerValue)
                    : Tenant::where('slug', $headerValue)->first();
            }
        }

        // 3. Check route parameter (if provided: /tenant/{tenant}/...)
        if (! $tenant && $request->route('tenant')) {
            $routeVal = $request->route('tenant');
            $tenant = $routeVal instanceof Tenant
                ? $routeVal
                : Tenant::where('slug', $routeVal)->orWhere('id', $routeVal)->first();
        }

        // 4. Check query string: ?tenant_id= or ?tenant=
        if (! $tenant && ($request->query('tenant_id') || $request->query('tenant'))) {
            $queryVal = $request->query('tenant_id') ?? $request->query('tenant');
            $tenant = is_numeric($queryVal)
                ? Tenant::find($queryVal)
                : Tenant::where('slug', $queryVal)->first();
        }

        // 5. Check subdomain: {tenant}.app.com
        if (! $tenant) {
            $host = $request->getHost();
            $parts = explode('.', $host);
            if (count($parts) >= 3) {
                $subdomain = $parts[0];
                $tenant = Tenant::where('slug', $subdomain)->orWhere('domain', $host)->first();
            }
        }

        // Validate tenant if found
        if ($tenant) {
            if ($tenant->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'The requested tenant account is suspended or inactive.',
                ], 403);
            }

            $tenantManager->setTenant($tenant);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tenant identification required. Please provide a valid [X-Tenant-ID] header or log in with a tenant-linked user account.',
            ], 400);
        }

        return $next($request);
    }
}
