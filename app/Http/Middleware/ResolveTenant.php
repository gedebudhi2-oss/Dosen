<?php

namespace App\Http\Middleware;

use App\Models\Attendance;
use App\Models\School;
use App\Models\SihadirUser;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $mode = 'default'): Response
    {
        /** @var TenantContext $context */
        $context = app(TenantContext::class);
        $context->clear();

        $user = $request->user();

        // Mode pusat: hanya SUPER_ADMIN, tanpa scope tenant aktif.
        if ($mode === 'platform') {
            if (! $user || ! $user->isSuperAdmin()) {
                abort(403, 'Hanya super admin yang dapat mengakses area pusat.');
            }
            $platform = School::query()->where('platform', true)->first();
            if ($platform) {
                // Simpan sebagai referensi, tapi tetap bypass scope.
                $context->set($platform);
                $context->markBypass();
            }
            return $next($request);
        }

        $school = $this->resolveSchool($request, $user);

        // SUPER_ADMIN boleh impersonate sekolah tenant.
        if ($user && $user->isSuperAdmin()) {
            $impersonated = $request->session()->get('impersonated_school_id');
            if ($impersonated) {
                $school = School::query()->whereKey($impersonated)->where('aktif', true)->where('platform', false)->first();
                if (! $school) {
                    $request->session()->forget(['impersonated_school_id', 'tenant_school_id']);
                    return redirect()->route('platform.schools.index')->with('error', 'Sekolah impersonasi tidak valid/aktif.');
                }
            } else {
                // Tanpa impersonasi, super admin harus berada di area pusat.
                return redirect()->route('platform.schools.index');
            }
        }

        if ($school) {
            // Jika user login ada, pastikan tenant cocok (kecuali superadmin impersonasi).
            if ($user && ! $user->isSuperAdmin() && (int) $user->school_id !== (int) $school->id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors([
                    'username' => 'Sesi tidak sesuai dengan sekolah. Silakan login kembali.',
                ]);
            }

            if (! $school->aktif) {
                if ($user) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
                abort(404, 'Sekolah tidak aktif.');
            }

            $context->set($school);
            $request->session()->put('tenant_school_id', $school->id);
        } else {
            // Halaman internal butuh tenant.
            if ($user) {
                $userSchool = School::query()->whereKey($user->school_id)->where('aktif', true)->first();
                if (! $userSchool) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return redirect()->route('login')->withErrors(['username' => 'Sekolah akun tidak ditemukan/aktif.']);
                }
                $context->set($userSchool);
                $request->session()->put('tenant_school_id', $userSchool->id);
            }
            // guest tanpa tenant: biarkan (login akan resolve dari input)
        }

        return $next($request);
    }

    private function resolveSchool(Request $request, $user): ?School
    {
        // 1) Subdomain
        $host = $request->getHost();
        $baseHost = $this->baseHost($request);
        $subdomain = $this->extractSubdomain($host, $baseHost);
        if ($subdomain && ! in_array($subdomain, ['www', 'app'], true)) {
            $school = School::query()->where('kode', $subdomain)->first();
            if ($school) {
                return $school;
            }
            // subdomain tidak dikenal
            if ($subdomain !== 'pusat') {
                abort(404, 'Sekolah tidak ditemukan.');
            }
            return School::query()->where('kode', 'pusat')->first();
        }

        // 2) User login
        if ($user && $user->school_id) {
            if ($user->isSuperAdmin()) {
                $impersonated = $request->session()->get('impersonated_school_id');
                if ($impersonated) {
                    return School::query()->whereKey($impersonated)->first();
                }
                return School::query()->where('platform', true)->first();
            }
            return School::query()->whereKey($user->school_id)->first();
        }

        // 3) Session (guest/login flow)
        $sessionSchoolId = $request->session()->get('tenant_school_id');
        if ($sessionSchoolId) {
            $school = School::query()->whereKey($sessionSchoolId)->first();
            if ($school) return $school;
        }

        // 4) Input kode sekolah (login form / query)
        $code = $request->input('school_code', $request->query('school'));
        if (is_string($code) && trim($code) !== '') {
            return School::query()->where('kode', trim($code))->first();
        }

        return null;
    }

    private function baseHost(Request $request): string
    {
        $appUrl = (string) config('app.url', '');
        $host = parse_url($appUrl, PHP_URL_HOST);
        return is_string($host) && $host !== '' ? strtolower($host) : '';
    }

    private function extractSubdomain(string $host, string $baseHost): ?string
    {
        $host = strtolower($host);
        if ($baseHost !== '' && str_ends_with($host, '.' . $baseHost)) {
            $sub = substr($host, 0, -strlen('.' . $baseHost));
            $sub = trim($sub, '.');
            if ($sub === '' || str_contains($sub, '.')) {
                return $sub !== '' ? explode('.', $sub)[0] : null;
            }
            return $sub;
        }

        // Fallback lokal: school.localhost
        if (str_ends_with($host, '.localhost')) {
            $sub = substr($host, 0, -strlen('.localhost'));
            return $sub !== '' ? $sub : null;
        }

        return null;
    }
}
