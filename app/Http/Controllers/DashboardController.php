<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Tenancy\TenantContext;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $timezone = app(TenantContext::class)->timezone();
        $today = Carbon::today($timezone)->toDateString();
        $setting = app(TenantContext::class)->school();

        $studentQuery = Student::query();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas(); // compat (kelas pertama)
        if ($allowedKelasList) {
            $studentQuery->whereIn('kelas', $allowedKelasList);
        }

        $totalSiswa = (clone $studentQuery)->count();
        $studentIds = (clone $studentQuery)->pluck('id');

        $todayAttendances = Attendance::with(['student'])
            ->whereDate('tanggal', $today)
            ->whereIn('student_id', $studentIds)
            ->get();

        $hadir = $todayAttendances->where('status', 'H')->count();
        $izinSakit = $todayAttendances->whereIn('status', ['I', 'S'])->count();
        $sudahAbsen = $todayAttendances->count();
        $belumAbsen = max($totalSiswa - $sudahAbsen, 0);
        $alpa = $todayAttendances->where('status', 'A')->count();
        $persenHadir = $totalSiswa > 0 ? round(($hadir / $totalSiswa) * 100, 1) : 0;

        $recent = Attendance::with(['student', 'recorder'])
            ->whereDate('tanggal', $today)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        return view('dashboard.index', compact(
            'setting',
            'today',
            'totalSiswa',
            'hadir',
            'izinSakit',
            'belumAbsen',
            'alpa',
            'persenHadir',
            'recent',
            'allowedKelas',
            'allowedKelasList'
        ));
    }
}
