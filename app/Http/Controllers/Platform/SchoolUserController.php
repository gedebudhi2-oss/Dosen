<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Controllers\AttendanceController;
use App\Models\School;
use App\Models\SihadirUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SchoolUserController extends Controller
{
    public function index(Request $request, School $school)
    {
        $this->ensureTenantSchool($school);
        $q = $request->input('q');

        $users = SihadirUser::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('role', '!=', 'SUPER_ADMIN')
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('nip', 'like', "%{$q}%")
                        ->orWhere('kelas_ampuan', 'like', "%{$q}%");
                });
            })
            ->orderByRaw("FIELD(role,'OPERATOR','GURU')")
            ->orderBy('kelas_ampuan')
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('platform.users.index', compact('school', 'users', 'q'));
    }

    public function create(School $school)
    {
        $this->ensureTenantSchool($school);
        return view('platform.users.form', [
            'school' => $school,
            'userAccount' => new SihadirUser(['role' => 'OPERATOR', 'kelas_ampuan' => 'ALL']),
            'mode' => 'create',
            'kelasOptions' => $this->kelasOptions(),
        ]);
    }

    public function store(Request $request, School $school)
    {
        $this->ensureTenantSchool($school);

        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('sihadir_users', 'nip')->where(fn ($q) => $q->where('school_id', $school->id))],
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('sihadir_users', 'username')->where(fn ($q) => $q->where('school_id', $school->id))],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['OPERATOR', 'GURU'])],
            'kelas_ampuan' => ['nullable', 'array'],
            'kelas_ampuan.*' => ['string', 'max:20'],
            'kelas_ampuan_text' => ['nullable', 'string', 'max:200'],
        ]);

        $kelasAmpuan = $this->normalizeKelasAmpuan($request->input('kelas_ampuan', []), $request->input('kelas_ampuan_text', ''), $data['role']);
        if ($data['role'] === 'GURU' && empty($kelasAmpuan)) {
            return back()->withErrors(['kelas_ampuan' => 'Pilih minimal satu kelas ampuan untuk Guru.'])->withInput();
        }

        SihadirUser::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'nip' => $data['nip'] ?? null,
            'nama' => $data['nama'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'kelas_ampuan' => $kelasAmpuan,
        ]);

        return redirect()->route('platform.schools.users.index', $school)->with('success', 'Akun pengguna sekolah berhasil ditambahkan.');
    }

    public function edit(School $school, SihadirUser $user)
    {
        $this->ensureTenantSchool($school);
        $this->ensureUserBelongsToSchool($school, $user);

        return view('platform.users.form', [
            'school' => $school,
            'userAccount' => $user,
            'mode' => 'edit',
            'kelasOptions' => $this->kelasOptions(),
        ]);
    }

    public function update(Request $request, School $school, SihadirUser $user)
    {
        $this->ensureTenantSchool($school);
        $this->ensureUserBelongsToSchool($school, $user);

        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('sihadir_users', 'nip')->where(fn ($q) => $q->where('school_id', $school->id))->ignore($user->id)],
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('sihadir_users', 'username')->where(fn ($q) => $q->where('school_id', $school->id))->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(['OPERATOR', 'GURU'])],
            'kelas_ampuan' => ['nullable', 'array'],
            'kelas_ampuan.*' => ['string', 'max:20'],
            'kelas_ampuan_text' => ['nullable', 'string', 'max:200'],
        ]);

        $kelasAmpuan = $this->normalizeKelasAmpuan($request->input('kelas_ampuan', []), $request->input('kelas_ampuan_text', ''), $data['role']);
        if ($data['role'] === 'GURU' && empty($kelasAmpuan)) {
            return back()->withErrors(['kelas_ampuan' => 'Pilih minimal satu kelas ampuan untuk Guru.'])->withInput();
        }

        $payload = [
            'nip' => $data['nip'] ?? null,
            'nama' => $data['nama'],
            'username' => $data['username'],
            'role' => $data['role'],
            'kelas_ampuan' => $kelasAmpuan,
        ];
        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return redirect()->route('platform.schools.users.index', $school)->with('success', 'Akun pengguna sekolah berhasil diperbarui.');
    }

    public function destroy(Request $request, School $school, SihadirUser $user)
    {
        $this->ensureTenantSchool($school);
        $this->ensureUserBelongsToSchool($school, $user);

        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();
        return redirect()->route('platform.schools.users.index', $school)->with('success', 'Akun pengguna sekolah berhasil dihapus.');
    }

    public function resetPassword(Request $request, School $school, SihadirUser $user)
    {
        $this->ensureTenantSchool($school);
        $this->ensureUserBelongsToSchool($school, $user);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);
        return back()->with('success', 'Password untuk ' . $user->nama . ' berhasil direset.');
    }

    private function ensureTenantSchool(School $school): void
    {
        if ($school->platform) {
            abort(404);
        }
    }

    private function ensureUserBelongsToSchool(School $school, SihadirUser $user): void
    {
        if ((int) $user->school_id !== (int) $school->id || $user->role === 'SUPER_ADMIN') {
            abort(404);
        }
    }

    private function normalizeKelasAmpuan($value, string $kelasText, string $role): ?string
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);
        if (trim($kelasText) !== '') {
            $items = array_merge($items, explode(',', $kelasText));
        }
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
}
