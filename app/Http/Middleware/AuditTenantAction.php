<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat aksi tulis yang dilakukan saat bypass tenant (area pusat)
 * atau saat SUPER_ADMIN melakukan impersonasi sekolah.
 */
class AuditTenantAction
{
    public function handle(Request $request, Closure $next): Response
    {
        // Simpan sebelum controller berjalan (stopImpersonate menghapus key ini).
        $impersonatedBefore = $request->session()->get('impersonated_school_id');
        $response = $next($request);

        $impersonatedId = $request->session()->get('impersonated_school_id') ?? $impersonatedBefore;

        $user = $request->user();
        if (! $user) {
            return $response;
        }

        $context = app(TenantContext::class);
        $bypass = $context->isBypassing();

        if (! $impersonatedId && ! $bypass) {
            return $response;
        }

        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        Log::channel('audit')->info('tenant_write', [
            'actor_id' => $user->id,
            'actor_username' => $user->username,
            'actor_role' => $user->role,
            'school_id' => $impersonatedId ? (int) $impersonatedId : $context->id(),
            'impersonating' => (bool) $impersonatedId,
            'tenant_bypass' => $bypass,
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'ip' => $request->ip(),
        ]);

        return $response;
    }
}
