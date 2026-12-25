<?php

namespace App\Http\Middleware;

use App\Models\Attendance;
use App\Models\SihadirUser;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSameTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $context = app(TenantContext::class);
        $tenantId = $context->id();

        // SUPER_ADMIN di area pusat (tanpa tenant aktif) diizinkan.
        if ($user && $user->isSuperAdmin() && $tenantId === null) {
            return $next($request);
        }

        if ($user && $tenantId !== null && ! $user->isSuperAdmin() && (int) $user->school_id !== (int) $tenantId) {
            abort(403, 'Akses tenant tidak valid.');
        }

        // Audit route binding penting.
        foreach ($request->route()?->parameters() ?? [] as $param) {
            $ownerId = $this->ownerSchoolId($param);
            if ($ownerId !== null && $tenantId !== null && (int) $ownerId !== (int) $tenantId) {
                abort(404);
            }
        }

        // Cek khusus attendance->student/recorder.
        $attendance = $request->route('attendance');
        if ($attendance instanceof Attendance) {
            $studentSchool = $attendance->student?->school_id;
            if ($tenantId !== null && $studentSchool !== null && (int) $studentSchool !== (int) $tenantId) {
                abort(404);
            }
            if ($attendance->recorded_by) {
                $recorderSchool = SihadirUser::withoutGlobalScopes()->whereKey($attendance->recorded_by)->value('school_id');
                if ($tenantId !== null && $recorderSchool !== null && (int) $recorderSchool !== (int) $tenantId) {
                    abort(404);
                }
            }
        }

        return $next($request);
    }

    private function ownerSchoolId(mixed $param): ?int
    {
        if ($param instanceof Student || $param instanceof Attendance || $param instanceof SihadirUser) {
            return $param->school_id ? (int) $param->school_id : null;
        }
        return null;
    }
}
