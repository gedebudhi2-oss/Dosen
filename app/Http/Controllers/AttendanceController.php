<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\School;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function scanPage(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $today = Carbon::today($this->timezone())->toDateString();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = $this->kelasOptions($allowedKelasList ?? $allowedKelas);

        $recent = Attendance::with('student')
            ->whereDate('tanggal', $today)
            ->when($allowedKelasList, fn($q) => $q->whereHas('student', fn($s) => $s->whereIn('kelas', $allowedKelasList)))
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        return view('attendance.scan', compact('setting', 'today', 'kelasOptions', 'allowedKelas', 'recent'));
    }

    /**
     * Endpoint untuk scan QR / input NISN (datang/pulang).
     * Penguncian ganda: 1x datang, 1x pulang per siswa per hari.
     */
    public function scanStore(Request $request)
    {
        $data = $request->validate([
            'nisn' => ['required', 'string'],
            'mode' => ['required', Rule::in(['datang', 'pulang'])],
            'tanggal' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $today = $data['tanggal'] ?? Carbon::today($this->timezone())->toDateString();
        $now = Carbon::now($this->timezone())->format('H:i:s');
        $setting = $this->setting();
        $zona = $setting->zona_waktu ?? '';

        $parsed = $this->extractNisn((string) $data['nisn']);
        if (!empty($parsed['error'])) {
            return $this->scanResponse($request, false, $parsed['error'], null);
        }
        $student = Student::where('nisn', $parsed['nisn'])->first();
        if (!$student) {
            return $this->scanResponse($request, false, 'NISN tidak ditemukan di sekolah ini. Pastikan QR/kode sesuai.', null);
        }

        if (!$user->canAccessKelas($student->kelas)) {
            return $this->scanResponse($request, false, 'Anda tidak memiliki akses untuk kelas ' . $student->kelas . '.', $student);
        }

        $attendance = Attendance::where('student_id', $student->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($data['mode'] === 'datang') {
            if ($attendance && $attendance->jam_datang) {
                $msg = "ABSEN DATANG DITOLAK (scan ganda). {$student->nama} sudah tercatat datang pada pukul " . substr($attendance->jam_datang, 0, 5) . " {$zona}.";
                return $this->scanResponse($request, false, $msg, $student, $attendance, 'warning');
            }

            $attendance = Attendance::updateOrCreate(
                ['student_id' => $student->id, 'tanggal' => $today],
                [
                    'school_id' => $student->school_id,
                    'status' => $attendance->status ?? 'H',
                    'jam_datang' => $now,
                    'recorded_by' => $user->id,
                ]
            );

            $msg = "Berhasil absen DATANG: {$student->nama} (Kelas {$student->kelas}) pukul " . substr($now, 0, 5) . " {$zona}.";
            return $this->scanResponse($request, true, $msg, $student, $attendance->fresh('student'), 'success', 'datang');
        }

        if ($attendance && $attendance->jam_pulang) {
            $msg = "ABSEN PULANG DITOLAK (scan ganda). {$student->nama} sudah tercatat pulang pada pukul " . substr($attendance->jam_pulang, 0, 5) . " {$zona}.";
            return $this->scanResponse($request, false, $msg, $student, $attendance, 'warning');
        }

        $attendance = Attendance::updateOrCreate(
            ['student_id' => $student->id, 'tanggal' => $today],
            [
                'school_id' => $student->school_id,
                'status' => $attendance->status ?? 'H',
                'jam_datang' => $attendance->jam_datang ?? null,
                'jam_pulang' => $now,
                'recorded_by' => $user->id,
            ]
        );

        $msg = "Berhasil absen PULANG: {$student->nama} (Kelas {$student->kelas}) pukul " . substr($now, 0, 5) . " {$zona}.";
        return $this->scanResponse($request, true, $msg, $student, $attendance->fresh('student'), 'success', 'pulang');
    }

    private function scanResponse(Request $request, bool $ok, string $message, $student = null, $attendance = null, string $level = 'error', string $mode = null)
    {
        $waUrl = null;
        if ($student && $student->wa_number && $attendance) {
            $waUrl = $this->buildWaUrl($student, $attendance, $mode ?? ($attendance->jam_pulang ? 'pulang' : 'datang'));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $ok,
                'level' => $level,
                'message' => $message,
                'student' => $student ? [
                    'id' => $student->id,
                    'nisn' => $student->nisn,
                    'nama' => $student->nama,
                    'kelas' => $student->kelas,
                    'nama_ortu' => $student->nama_ortu,
                ] : null,
                'attendance' => $attendance ? [
                    'status' => $attendance->status,
                    'jam_datang' => $attendance->jam_datang,
                    'jam_pulang' => $attendance->jam_pulang,
                ] : null,
                'wa_url' => $waUrl,
            ], $ok ? 200 : 422);
        }

        $flashKey = $ok ? 'success' : ($level === 'warning' ? 'warning' : 'error');
        return back()->with($flashKey, $message)->with('wa_url', $waUrl);
    }

    public function manual(Request $request)
    {
        $user = $request->user();
        $setting = $this->setting();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = $this->kelasOptions($allowedKelasList ?? $allowedKelas);

        $kelas = $request->input('kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        if (!$user->canAccessKelas($kelas)) {
            abort(403, 'Akses kelas ditolak.');
        }
        $tanggal = $request->input('tanggal', Carbon::today($this->timezone())->toDateString());

        $students = Student::where('kelas', $kelas)
            ->orderBy('nama')
            ->get();

        $attendances = Attendance::whereDate('tanggal', $tanggal)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return view('attendance.manual', compact('setting', 'kelasOptions', 'kelas', 'tanggal', 'students', 'attendances', 'allowedKelas'));
    }

    public function manualStore(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'kelas' => ['required', 'string'],
            'status' => ['required', 'array'],
            'status.*' => ['required', Rule::in(['H', 'S', 'I', 'A'])],
            'catatan' => ['nullable', 'array'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
            'jam_datang' => ['nullable', 'array'],
            'jam_datang.*' => ['nullable'],
            'jam_pulang' => ['nullable', 'array'],
            'jam_pulang.*' => ['nullable'],
        ]);

        $user = $request->user();
        if (!$user->canAccessKelas($data['kelas'])) {
            abort(403, 'Akses kelas ditolak.');
        }

        $students = Student::where('kelas', $data['kelas'])->whereIn('id', array_keys($data['status']))->get();
        $now = Carbon::now($this->timezone())->format('H:i:s');
        $count = 0;

        foreach ($students as $student) {
            $status = $data['status'][$student->id] ?? 'A';
            $catatan = $data['catatan'][$student->id] ?? null;
            $existing = Attendance::where('student_id', $student->id)->whereDate('tanggal', $data['tanggal'])->first();

            $jamDatang = $existing->jam_datang ?? null;
            $jamPulang = $existing->jam_pulang ?? null;

            if ($status === 'H') {
                if (!$jamDatang) $jamDatang = $now;
            }

            $inDatang = $data['jam_datang'][$student->id] ?? null;
            $inPulang = $data['jam_pulang'][$student->id] ?? null;
            if (!empty($inDatang)) $jamDatang = $inDatang;
            if (!empty($inPulang)) $jamPulang = $inPulang;

            Attendance::updateOrCreate(
                ['student_id' => $student->id, 'tanggal' => $data['tanggal']],
                [
                    'school_id' => $student->school_id,
                    'status' => $status,
                    'jam_datang' => $jamDatang,
                    'jam_pulang' => $jamPulang,
                    'catatan' => $catatan,
                    'recorded_by' => $user->id,
                ]
            );
            $count++;
        }

        return redirect()->route('attendance.manual', ['kelas' => $data['kelas'], 'tanggal' => $data['tanggal']])
            ->with('success', "Absensi manual tersimpan untuk {$count} siswa (Kelas {$data['kelas']}, {$data['tanggal']}).");
    }

    public function markPulang(Request $request, Attendance $attendance)
    {
        $user = $request->user();
        $attendance->load('student');
        if (!$user->canAccessKelas($attendance->student->kelas)) {
            abort(403);
        }

        if ($attendance->jam_pulang) {
            $zona = $this->setting()->zona_waktu ?? '';
            return back()->with('warning', "Siswa sudah tercatat pulang pukul " . substr($attendance->jam_pulang, 0, 5) . " {$zona}.");
        }

        $attendance->update([
            'jam_pulang' => Carbon::now($this->timezone())->format('H:i:s'),
            'recorded_by' => $user->id,
        ]);

        $waUrl = $this->buildWaUrl($attendance->student, $attendance->fresh(), 'pulang');
        return back()->with('success', "Jam pulang {$attendance->student->nama} berhasil dicatat.")->with('wa_url', $waUrl);
    }

    public function sendWa(Attendance $attendance, Request $request)
    {
        $user = $request->user();
        $attendance->load('student');
        if (!$user->canAccessKelas($attendance->student->kelas)) {
            abort(403);
        }
        $mode = $request->query('mode', $attendance->jam_pulang ? 'pulang' : 'datang');
        $url = $this->buildWaUrl($attendance->student, $attendance, $mode);
        if (!$url) {
            return back()->with('error', 'Nomor WhatsApp orang tua belum diisi untuk siswa ini.');
        }
        return redirect()->away($url);
    }

    public function buildWaUrl(Student $student, Attendance $attendance, string $mode = 'datang'): ?string
    {
        $number = $student->wa_number;
        if (!$number) return null;

        $setting = $this->setting();
        $template = $setting->wa_template ?: "Yth. Bapak/Ibu {nama_ortu}, wali dari {nama_siswa} ({kelas}). Kami informasikan bahwa putra/putri Bapak/Ibu hari ini ({tanggal}) tercatat {status} pukul {jam} di {nama_sekolah}. Catatan: {catatan}. Terima kasih.";

        $statusLabel = $attendance->statusLabel();
        if ($mode === 'pulang' && $attendance->status === 'H') {
            $statusLabel = 'Pulang';
        } elseif ($mode === 'datang' && $attendance->status === 'H') {
            $statusLabel = 'Hadir (Datang)';
        }

        $jam = $mode === 'pulang' ? $attendance->jam_pulang : $attendance->jam_datang;
        $jam = $jam ? substr($jam, 0, 5) . ' ' . ($setting->zona_waktu ?? '') : '-';

        $map = [
            '{nama_ortu}' => $student->nama_ortu ?: 'Orang Tua/Wali',
            '{nama_siswa}' => $student->nama,
            '{kelas}' => $student->kelas,
            '{tanggal}' => Carbon::parse($attendance->tanggal)->locale('id')->translatedFormat('l, d F Y'),
            '{status}' => $statusLabel,
            '{jam}' => $jam,
            '{nama_sekolah}' => $setting->nama_sekolah,
            '{catatan}' => $attendance->catatan ?: '-',
        ];

        $text = strtr($template, $map);
        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    public static function kelasOptions($allowedKelas = null): array
    {
        $all = ['1','2','3','4','5','6'];
        if (is_array($allowedKelas)) {
            $list = array_values(array_filter(array_map('strval', $allowedKelas)));
            return !empty($list) ? $list : $all;
        }
        if (is_string($allowedKelas) && trim($allowedKelas) !== '') {
            $list = array_values(array_filter(array_map('trim', explode(',', $allowedKelas))));
            if (count($list) > 1) return $list;
            $one = $list[0] ?? $allowedKelas;
            return [$one];
        }
        $db = Student::query()->select('kelas')->distinct()->orderBy('kelas')->pluck('kelas')->toArray();

        $fromTeachers = [];
        try {
            $teacherKelas = \App\Models\SihadirUser::query()
                ->whereNotNull('kelas_ampuan')
                ->where('kelas_ampuan', '<>', '')
                ->pluck('kelas_ampuan');
            foreach ($teacherKelas as $raw) {
                foreach (explode(',', (string) $raw) as $part) {
                    $k = trim($part);
                    if ($k !== '' && strtoupper($k) !== 'ALL') $fromTeachers[] = $k;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $merged = array_values(array_unique(array_merge($all, $db, $fromTeachers)));
        natcasesort($merged);
        return array_values($merged);
    }

    private function timezone(): string
    {
        return app(TenantContext::class)->timezone();
    }

    private function setting(): School
    {
        $school = app(TenantContext::class)->school();
        if ($school) {
            return $school;
        }

        return School::query()->where('platform', false)->orderBy('id')->firstOrFail();
    }

    private function extractNisn(string $raw): array
    {
        $value = trim($raw);
        // Format QR baru: SICAKRA|{kode_sekolah}|{nisn}
        $parts = array_map('trim', explode('|', $value));
        if (count($parts) === 3 && strtoupper($parts[0]) === 'SICAKRA') {
            $kode = $parts[1];
            $nisn = $parts[2];
            $tenantKode = app(TenantContext::class)->kode();
            if ($tenantKode && strcasecmp($kode, $tenantKode) !== 0) {
                return ['nisn' => $nisn, 'error' => 'QR ini milik sekolah lain. Gunakan QR dari sekolah yang sedang aktif.'];
            }
            return ['nisn' => $nisn, 'error' => null];
        }

        return ['nisn' => $value, 'error' => null];
    }
}
