<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\AttendanceController;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelas = $request->input('kelas', $allowedKelas ?: '');
        $q = $request->input('q');

        $students = Student::query()
            ->when($allowedKelasList, fn($qr) => $qr->whereIn('kelas', $allowedKelasList))
            ->when($kelas !== '', function ($qr) use ($kelas, $user) {
                if ($user->canAccessKelas($kelas)) $qr->where('kelas', $kelas);
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                      ->orWhere('nisn', 'like', "%{$q}%")
                      ->orWhere('nama_ortu', 'like', "%{$q}%");
                });
            })
            ->orderBy('kelas')
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);
        return view('students.index', compact('students', 'kelasOptions', 'kelas', 'q', 'allowedKelas'));
    }

    public function create()
    {
        $user = request()->user();
        $kelasOptions = AttendanceController::kelasOptions($user->allowedKelasList() ?? $user->allowedKelas());
        return view('students.form', [
            'student' => new Student(),
            'kelasOptions' => $kelasOptions,
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $schoolId = $this->schoolId();
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:30', Rule::unique('students', 'nisn')->where(fn($q) => $q->where('school_id', $schoolId))],
            'nama' => ['required', 'string', 'max:120'],
            'kelas' => ['required', 'string', 'max:10'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'nama_ortu' => ['nullable', 'string', 'max:120'],
            'no_wa_ortu' => ['nullable', 'string', 'max:30'],
        ]);

        if (!$user->canAccessKelas($data['kelas'])) {
            abort(403, 'Anda tidak boleh menambah siswa di kelas lain.');
        }

        $data['school_id'] = $schoolId;
        Student::create($data);
        return redirect()->route('students.index', ['kelas' => $user->allowedKelas() ?: $data['kelas']])
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        $user = request()->user();
        if (!$user->canAccessKelas($student->kelas)) abort(403);
        $kelasOptions = AttendanceController::kelasOptions($user->allowedKelasList() ?? $user->allowedKelas());
        return view('students.form', [
            'student' => $student,
            'kelasOptions' => $kelasOptions,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $user = $request->user();
        if (!$user->canAccessKelas($student->kelas)) abort(403);

        $schoolId = $this->schoolId();
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:30', Rule::unique('students', 'nisn')->where(fn($q) => $q->where('school_id', $schoolId))->ignore($student->id)],
            'nama' => ['required', 'string', 'max:120'],
            'kelas' => ['required', 'string', 'max:10'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'nama_ortu' => ['nullable', 'string', 'max:120'],
            'no_wa_ortu' => ['nullable', 'string', 'max:30'],
        ]);

        if (!$user->canAccessKelas($data['kelas'])) {
            abort(403, 'Anda tidak boleh memindahkan siswa ke kelas lain.');
        }

        $student->update($data);
        return redirect()->route('students.index', ['kelas' => $user->allowedKelas() ?: $data['kelas']])
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        $user = request()->user();
        if (!$user->canAccessKelas($student->kelas)) abort(403);
        $kelas = $student->kelas;
        $student->delete();
        return redirect()->route('students.index', ['kelas' => $user->allowedKelas() ?: $kelas])
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function promoteForm(Request $request)
    {
        $user = $request->user();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);

        $fromKelas = $request->input('from_kelas', $allowedKelas ?: ($kelasOptions[0] ?? '1'));
        if ($fromKelas !== '' && !$user->canAccessKelas($fromKelas)) {
            abort(403, 'Akses kelas ditolak.');
        }

        $allKelas = AttendanceController::kelasOptions();
        $targetOptions = $this->promotionTargets($allKelas, $user);

        $students = Student::query()
            ->when($allowedKelasList, fn($qr) => $qr->whereIn('kelas', $allowedKelasList))
            ->when($fromKelas !== '', fn($qr) => $qr->where('kelas', $fromKelas))
            ->orderBy('nama')
            ->get();

        return view('students.promote', compact(
            'kelasOptions', 'allKelas', 'targetOptions', 'fromKelas', 'students', 'allowedKelas'
        ));
    }

    public function promote(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'from_kelas' => ['required', 'string', 'max:10'],
            'to_kelas' => ['required', 'string', 'max:10', 'different:from_kelas'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa yang akan dinaikkan.',
            'student_ids.min' => 'Pilih minimal satu siswa yang akan dinaikkan.',
        ]);

        if (!$user->canAccessKelas($data['from_kelas']) || !$user->canAccessKelas($data['to_kelas'])) {
            abort(403, 'Anda tidak memiliki akses untuk memindahkan siswa ke kelas tersebut.');
        }

        $eligibleIds = Student::query()
            ->where('kelas', $data['from_kelas'])
            ->whereIn('id', $data['student_ids'])
            ->pluck('id');

        if ($eligibleIds->isEmpty()) {
            return back()->with('warning', 'Tidak ada siswa valid yang dipilih untuk dinaikkan dari kelas ' . $data['from_kelas'] . '.');
        }

        $count = Student::whereIn('id', $eligibleIds)->update(['kelas' => $data['to_kelas']]);

        $labelTujuan = in_array($data['to_kelas'], ['LULUS', 'ALUMNI'], true) ? $data['to_kelas'] : 'Kelas ' . $data['to_kelas'];
        $redirectKelas = in_array($data['to_kelas'], ['LULUS', 'ALUMNI'], true) ? $data['from_kelas'] : $data['to_kelas'];

        return redirect()->route('students.promote.form', ['from_kelas' => $redirectKelas])
            ->with('success', "{$count} siswa berhasil dipindahkan dari Kelas {$data['from_kelas']} ke {$labelTujuan}. Riwayat absensi tetap tersimpan.");
    }

    private function promotionTargets(array $allKelas, $user): array
    {
        $targets = $allKelas;
        foreach (['LULUS', 'ALUMNI'] as $extra) {
            if (!in_array($extra, $targets, true)) $targets[] = $extra;
        }
        $targets = array_values(array_filter($targets, fn($k) => $user->canAccessKelas((string) $k)));
        return $targets;
    }

    public function cards(Request $request)
    {
        $user = $request->user();
        $allowedKelasList = $user->allowedKelasList();
        $allowedKelas = $user->allowedKelas();
        $kelas = $request->input('kelas', $allowedKelas ?: '1');
        if (!$user->canAccessKelas($kelas)) abort(403);

        $ids = $request->input('ids');
        $query = Student::query()->where('kelas', $kelas)->orderBy('nama');
        if ($ids) {
            $idArr = is_array($ids) ? $ids : explode(',', $ids);
            $query->whereIn('id', $idArr);
        }
        $students = $query->get();
        $kelasOptions = AttendanceController::kelasOptions($allowedKelasList ?? $allowedKelas);
        $setting = app(TenantContext::class)->school();

        return view('students.cards', compact('students', 'kelas', 'kelasOptions', 'setting', 'allowedKelas'));
    }

    private function schoolId(): int
    {
        $id = app(TenantContext::class)->id();
        if ($id) return $id;

        $school = \App\Models\School::query()->where('platform', false)->orderBy('id')->first();
        if (! $school) {
            abort(500, 'Konteks sekolah tidak ditemukan.');
        }
        return (int) $school->id;
    }
}
