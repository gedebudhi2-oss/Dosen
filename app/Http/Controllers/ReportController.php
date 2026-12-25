<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SihadirUser;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\AttendanceController;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);

        $mode = $request->input('mode', 'bulanan');
        $kelas = $request->input('kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        $month = (int) $request->input('month', Carbon::now($this->timezone())->month);
        $year = (int) $request->input('year', Carbon::now($this->timezone())->year);

        if (!$user->canAccessKelas($kelas)) abort(403);

        [$start, $end, $periodLabel] = $this->resolvePeriod($mode, $month, $year);

        $students = Student::where('kelas', $kelas)->orderBy('nama')->get();
        $studentIds = $students->pluck('id');

        $attendances = Attendance::whereIn('student_id', $studentIds)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('student_id');

        $effectiveDays = Attendance::whereIn('student_id', $studentIds)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->distinct('tanggal')
            ->count('tanggal');

        $rows = $students->map(function ($student) use ($attendances, $effectiveDays) {
            $items = $attendances->get($student->id, collect());
            $H = $items->where('status', 'H')->count();
            $S = $items->where('status', 'S')->count();
            $I = $items->where('status', 'I')->count();
            $A = $items->where('status', 'A')->count();
            $total = $H + $S + $I + $A;
            $denom = $effectiveDays > 0 ? $effectiveDays : max($total, 1);
            $percent = $denom > 0 ? round(($H / $denom) * 100, 1) : 0;
            $predikat = $this->predikat($percent);
            return [
                'student' => $student,
                'H' => $H, 'S' => $S, 'I' => $I, 'A' => $A,
                'total' => $total,
                'percent' => $percent,
                'predikat' => $predikat,
            ];
        });

        $summary = [
            'H' => $rows->sum('H'),
            'S' => $rows->sum('S'),
            'I' => $rows->sum('I'),
            'A' => $rows->sum('A'),
            'effectiveDays' => $effectiveDays,
            'students' => $students->count(),
        ];

        return view('reports.index', compact(
            'setting', 'kelasOptions', 'kelas', 'mode', 'month', 'year',
            'periodLabel', 'start', 'end', 'rows', 'summary', 'allowedKelas'
        ));
    }

    public function exportCsv(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $mode = $request->input('mode', 'bulanan');
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);
        $kelas = $request->input('kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        $month = (int) $request->input('month', now($this->timezone())->month);
        $year = (int) $request->input('year', now($this->timezone())->year);
        if (!$user->canAccessKelas($kelas)) abort(403);

        [$start, $end, $periodLabel] = $this->resolvePeriod($mode, $month, $year);
        $students = Student::where('kelas', $kelas)->orderBy('nama')->get();
        $attendances = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy('student_id');
        $effectiveDays = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->distinct('tanggal')->count('tanggal');

        $filename = 'Rekap_Absensi_Kelas_' . $kelas . '_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $periodLabel) . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($students, $attendances, $effectiveDays, $setting, $kelas, $periodLabel) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [$setting->nama_sekolah]);
            fputcsv($out, ['Rekap Kehadiran Siswa']);
            fputcsv($out, ['Kelas', $kelas]);
            fputcsv($out, ['Periode', $periodLabel]);
            fputcsv($out, ['Hari Efektif', $effectiveDays]);
            fputcsv($out, []);
            fputcsv($out, ['No', 'NISN', 'Nama Siswa', 'L/P', 'Hadir (H)', 'Sakit (S)', 'Izin (I)', 'Alpa (A)', 'Total', '% Hadir', 'Predikat']);

            $no = 1;
            foreach ($students as $student) {
                $items = $attendances->get($student->id, collect());
                $H = $items->where('status', 'H')->count();
                $S = $items->where('status', 'S')->count();
                $I = $items->where('status', 'I')->count();
                $A = $items->where('status', 'A')->count();
                $total = $H + $S + $I + $A;
                $denom = $effectiveDays > 0 ? $effectiveDays : max($total, 1);
                $percent = $denom > 0 ? round(($H / $denom) * 100, 1) : 0;
                fputcsv($out, [$no++, $student->nisn, $student->nama, $student->jk, $H, $S, $I, $A, $total, $percent . '%', $this->predikat($percent) ?? '-']);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function print(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);
        $mode = $request->input('mode', 'bulanan');
        $kelas = $request->input('kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        $month = (int) $request->input('month', now($this->timezone())->month);
        $year = (int) $request->input('year', now($this->timezone())->year);
        if (!$user->canAccessKelas($kelas)) abort(403);

        [$start, $end, $periodLabel] = $this->resolvePeriod($mode, $month, $year);
        $students = Student::where('kelas', $kelas)->orderBy('nama')->get();
        $attendances = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy('student_id');
        $effectiveDays = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->distinct('tanggal')->count('tanggal');

        $rows = $students->map(function ($student) use ($attendances, $effectiveDays) {
            $items = $attendances->get($student->id, collect());
            $H = $items->where('status', 'H')->count();
            $S = $items->where('status', 'S')->count();
            $I = $items->where('status', 'I')->count();
            $A = $items->where('status', 'A')->count();
            $total = $H + $S + $I + $A;
            $denom = $effectiveDays > 0 ? $effectiveDays : max($total, 1);
            $percent = $denom > 0 ? round(($H / $denom) * 100, 1) : 0;
            return [
                'student' => $student,
                'H' => $H, 'S' => $S, 'I' => $I, 'A' => $A,
                'total' => $total,
                'percent' => $percent,
                'predikat' => $this->predikat($percent),
            ];
        });

        $wali = SihadirUser::query()
            ->where('role', 'GURU')
            ->where(function ($q) use ($kelas) {
                $q->where('kelas_ampuan', $kelas)
                    ->orWhere('kelas_ampuan', 'ALL')
                    ->orWhereRaw("FIND_IN_SET(?, REPLACE(kelas_ampuan, ' ', ''))", [$kelas]);
            })
            ->orderByRaw("CASE WHEN kelas_ampuan = ? THEN 0 WHEN kelas_ampuan = 'ALL' THEN 2 ELSE 1 END", [$kelas])
            ->first();
        $waliKelas = $wali ? $wali->nama : ($user->isGuru() ? $user->nama : '........................................');

        $summary = ['effectiveDays' => $effectiveDays];
        return view('reports.print', compact('setting','kelas','periodLabel','rows','summary','waliKelas','start','end'));
    }

    public function appreciation(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);

        $mode = $request->input('mode', 'semester1');
        $kelas = $request->input('kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        $month = (int) $request->input('month', now($this->timezone())->month);
        $year = (int) $request->input('year', now($this->timezone())->year);
        if (!$user->canAccessKelas($kelas)) abort(403);

        [$start, $end, $periodLabel] = $this->resolvePeriod($mode, $month, $year);
        $students = Student::where('kelas', $kelas)->orderBy('nama')->get();
        $attendances = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy('student_id');
        $effectiveDays = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->distinct('tanggal')->count('tanggal');

        $rows = $students->map(function ($student) use ($attendances, $effectiveDays) {
            $items = $attendances->get($student->id, collect());
            $H = $items->where('status', 'H')->count();
            $denom = $effectiveDays > 0 ? $effectiveDays : max($items->count(), 1);
            $percent = $denom > 0 ? round(($H / $denom) * 100, 1) : 0;
            $predikat = $this->predikat($percent);
            return [
                'student' => $student,
                'H' => $H,
                'percent' => $percent,
                'predikat' => $predikat,
            ];
        })->filter(fn($r) => $r['predikat'] !== null)->sortByDesc('percent')->values();

        return view('reports.appreciation', compact('setting','kelasOptions','kelas','mode','month','year','periodLabel','rows','effectiveDays','allowedKelas'));
    }

    public function certificate(Request $request, Student $student)
    {
        $user = $request->user();
        if (!$user->canAccessKelas($student->kelas)) abort(403);
        $setting = $this->setting();
        $mode = $request->input('mode', 'semester1');
        $month = (int) $request->input('month', now($this->timezone())->month);
        $year = (int) $request->input('year', now($this->timezone())->year);
        [$start, $end, $periodLabel] = $this->resolvePeriod($mode, $month, $year);

        $items = Attendance::where('student_id', $student->id)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])->get();
        $effectiveDays = Attendance::whereHas('student', fn($q) => $q->where('kelas', $student->kelas))
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->distinct('tanggal')->count('tanggal');
        $H = $items->where('status', 'H')->count();
        $denom = $effectiveDays > 0 ? $effectiveDays : max($items->count(), 1);
        $percent = $denom > 0 ? round(($H / $denom) * 100, 1) : 0;
        $predikat = $this->predikat($percent) ?? 'Apresiasi Kehadiran';

        return view('reports.certificate', compact('setting','student','periodLabel','percent','predikat','effectiveDays','H'));
    }

    private function resolvePeriod(string $mode, int $month, int $year): array
    {
        $tz = $this->timezone();
        if ($mode === 'semester1') {
            $start = Carbon::create($year, 7, 1, 0, 0, 0, $tz)->startOfMonth();
            $end = Carbon::create($year, 12, 31, 0, 0, 0, $tz)->endOfMonth();
            $label = "Semester 1 (Juli–Desember $year)";
        } elseif ($mode === 'semester2') {
            $start = Carbon::create($year, 1, 1, 0, 0, 0, $tz)->startOfMonth();
            $end = Carbon::create($year, 6, 30, 0, 0, 0, $tz)->endOfMonth();
            $label = "Semester 2 (Januari–Juni $year)";
        } else {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, $tz)->startOfMonth();
            $end = (clone $start)->endOfMonth();
            $label = $start->locale('id')->translatedFormat('F Y');
        }
        return [$start, $end, $label];
    }

    private function predikat(float $percent): ?string
    {
        if ($percent >= 98) return 'Duta Disiplin';
        if ($percent >= 95) return 'Sahabat Hadir';
        if ($percent >= 90) return 'Bintang Semangat';
        return null;
    }

    private function timezone(): string
    {
        return app(TenantContext::class)->timezone();
    }

    private function setting()
    {
        return app(TenantContext::class)->school() ?? \App\Models\School::query()->where('platform', false)->orderBy('id')->first();
    }
}
