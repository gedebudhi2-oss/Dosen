<?php

namespace App\Http\Controllers;

use App\Models\SihadirUser;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Http\Controllers\AttendanceController;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');
        $teachers = SihadirUser::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                      ->orWhere('username', 'like', "%{$q}%")
                      ->orWhere('nip', 'like', "%{$q}%")
                      ->orWhere('kelas_ampuan', 'like', "%{$q}%");
                });
            })
            ->where('role', '!=', 'SUPER_ADMIN')
            ->orderByRaw("FIELD(role,'OPERATOR','GURU')")
            ->orderBy('kelas_ampuan')
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('teachers.index', compact('teachers', 'q'));
    }

    public function create()
    {
        $kelasOptions = $this->kelasOptions();
        return view('teachers.form', [
            'teacher' => new SihadirUser(),
            'mode' => 'create',
            'kelasOptions' => $kelasOptions,
        ]);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId();
        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('sihadir_users', 'nip')->where(fn($q) => $q->where('school_id', $schoolId))],
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('sihadir_users', 'username')->where(fn($q) => $q->where('school_id', $schoolId))],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['OPERATOR', 'GURU'])],
            'kelas_ampuan' => ['nullable', 'array'],
            'kelas_ampuan.*' => ['string', 'max:20'],
        ]);

        $kelasInput = $request->input('kelas_ampuan', []);
        $kelasText = $request->input('kelas_ampuan_text', '');
        if (is_string($kelasText) && trim($kelasText) !== '') {
            $kelasInput = array_merge((array)$kelasInput, explode(',', $kelasText));
        }
        $kelasAmpuan = $this->normalizeKelasAmpuan($kelasInput, $data['role']);
        if ($data['role'] === 'GURU' && empty($kelasAmpuan)) {
            return back()->withErrors(['kelas_ampuan' => 'Pilih minimal satu kelas ampuan untuk Guru.'])->withInput();
        }

        $data['kelas_ampuan'] = $kelasAmpuan;
        $data['password'] = Hash::make($data['password']);
        $data['school_id'] = $schoolId;
        SihadirUser::create($data);

        return redirect()->route('teachers.index')->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(SihadirUser $teacher)
    {
        $this->ensureSameSchool($teacher);
        $kelasOptions = $this->kelasOptions();
        return view('teachers.form', [
            'teacher' => $teacher,
            'mode' => 'edit',
            'kelasOptions' => $kelasOptions,
        ]);
    }

    public function update(Request $request, SihadirUser $teacher)
    {
        $this->ensureSameSchool($teacher);
        $schoolId = $this->schoolId();
        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('sihadir_users', 'nip')->where(fn($q) => $q->where('school_id', $schoolId))->ignore($teacher->id)],
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('sihadir_users', 'username')->where(fn($q) => $q->where('school_id', $schoolId))->ignore($teacher->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(['OPERATOR', 'GURU'])],
            'kelas_ampuan' => ['nullable', 'array'],
            'kelas_ampuan.*' => ['string', 'max:20'],
        ]);

        $kelasInput = $request->input('kelas_ampuan', []);
        $kelasText = $request->input('kelas_ampuan_text', '');
        if (is_string($kelasText) && trim($kelasText) !== '') {
            $kelasInput = array_merge((array)$kelasInput, explode(',', $kelasText));
        }
        $kelasAmpuan = $this->normalizeKelasAmpuan($kelasInput, $data['role']);
        if ($data['role'] === 'GURU' && empty($kelasAmpuan)) {
            return back()->withErrors(['kelas_ampuan' => 'Pilih minimal satu kelas ampuan untuk Guru.'])->withInput();
        }

        $data['kelas_ampuan'] = $kelasAmpuan;

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if ($teacher->id === $request->user()->id && $data['role'] !== 'OPERATOR') {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.'])->withInput();
        }

        $teacher->update($data);
        return redirect()->route('teachers.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, SihadirUser $teacher)
    {
        $this->ensureSameSchool($teacher);
        if ($teacher->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $teacher->delete();
        return redirect()->route('teachers.index')->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function resetPassword(Request $request, SihadirUser $teacher)
    {
        $this->ensureSameSchool($teacher);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);
        $teacher->update(['password' => Hash::make($data['password'])]);
        return back()->with('success', 'Password untuk ' . $teacher->nama . ' berhasil direset.');
    }

    private function normalizeKelasAmpuan($value, string $role): ?string
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);
        $items = array_values(array_unique(array_filter(array_map(function ($v) {
            return trim((string) $v);
        }, $items))));

        if (in_array('ALL', $items, true)) {
            return 'ALL';
        }

        if (empty($items)) {
            return $role === 'OPERATOR' ? 'ALL' : null;
        }

        sort($items);
        return implode(',', $items);
    }

    private function kelasOptions(): array
    {
        return AttendanceController::kelasOptions();
    }

    private function schoolId(): int
    {
        $id = app(TenantContext::class)->id();
        if (! $id) abort(500, 'Konteks sekolah tidak ditemukan.');
        return $id;
    }

    private function ensureSameSchool(SihadirUser $teacher): void
    {
        $schoolId = $this->schoolId();
        if ((int) $teacher->school_id !== (int) $schoolId || $teacher->isSuperAdmin()) {
            abort(404);
        }
    }
}
