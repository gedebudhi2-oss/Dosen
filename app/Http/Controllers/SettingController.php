<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\School;
use App\Models\SihadirUser;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        $setting = $this->school();
        return view('settings.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        $rules = [
            'app_name' => ['required', 'string', 'max:80'],
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kota' => ['nullable', 'string', 'max:100'],
            'pemerintah_daerah' => ['nullable', 'string', 'max:150'],
            'kepala_sekolah' => ['nullable', 'string', 'max:120'],
            'nip_kepsek' => ['nullable', 'string', 'max:40'],
            'tahun_ajaran' => ['nullable', 'string', 'max:20'],
            'semester' => ['required', 'in:Semester 1,Semester 2'],
            'jam_masuk' => ['nullable'],
            'jam_pulang' => ['nullable'],
            'timezone' => ['required', 'string', Rule::in(\DateTimeZone::listIdentifiers())],
            'wa_template' => ['nullable', 'string'],
        ];
        if ($request->user()->isSuperAdmin()) {
            $rules['logo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
            $rules['remove_logo'] = ['nullable', 'boolean'];
            $rules['login_image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
            $rules['remove_login_image'] = ['nullable', 'boolean'];
        }

        $data = $request->validate($rules);

        $school = $this->school();

        if ($request->user()->isSuperAdmin()) {
            if ($request->boolean('remove_logo')) {
                $old = $school->logo_path;
                $data['logo_path'] = null;
                if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                    Storage::disk('public')->delete($old);
                }
            }
            if ($request->hasFile('logo')) {
                $old = $school->logo_path;
                $data['logo_path'] = $request->file('logo')->store('school-logos/' . $school->id, 'public');
                if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                    Storage::disk('public')->delete($old);
                }
            }
            if ($request->boolean('remove_login_image')) {
                $old = $school->login_image_path;
                $data['login_image_path'] = null;
                if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                    Storage::disk('public')->delete($old);
                }
            }
            if ($request->hasFile('login_image')) {
                $old = $school->login_image_path;
                $data['login_image_path'] = $request->file('login_image')->store('school-login-images/' . $school->id, 'public');
                if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                    Storage::disk('public')->delete($old);
                }
            }
        }

        unset($data['logo'], $data['remove_logo'], $data['login_image'], $data['remove_login_image']);
        $school->update($data);

        return back()->with('success', 'Pengaturan sekolah berhasil disimpan. Semua kop/laporan/WA akan mengikuti data ini.');
    }

    public function backup()
    {
        $school = $this->school();
        $tz = $school->timezone ?: config('app.timezone', 'UTC');
        $payload = [
            'app' => $school->app_name,
            'schema_version' => 2,
            'school' => $school->nama_sekolah,
            'school_id' => $school->id,
            'school_code' => $school->kode,
            'exported_at' => now($tz)->toDateTimeString(),
            'schools' => [DB::table('schools')->where('id', $school->id)->first()],
            'sihadir_users' => DB::table('sihadir_users')->where('school_id', $school->id)->get(),
            'students' => DB::table('students')->where('school_id', $school->id)->get(),
            'attendances' => DB::table('attendances')->where('school_id', $school->id)->get(),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', (string) ($school->kode ?: $school->app_name)));
        $name = 'backup-' . ($slug ?: 'sekolah') . '-' . now($tz)->format('Ymd-His') . '.json';
        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"$name\"",
        ]);
    }

    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt'],
        ]);

        $content = file_get_contents($request->file('backup_file')->getRealPath());
        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['students'])) {
            return back()->with('error', 'File backup tidak valid.');
        }

        $school = $this->school();
        $schoolId = (int) $school->id;
        $currentUserId = $request->user()->id;

        $backupSchoolCode = $data['school_code'] ?? ($data['schools'][0]['kode'] ?? null);
        if ($backupSchoolCode !== null && strcasecmp((string) $backupSchoolCode, (string) $school->kode) !== 0) {
            return back()->with('error', 'File backup ini milik sekolah lain. Restore ditolak agar data tidak tertukar.');
        }
        if ($backupSchoolCode === null && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Format backup lama hanya bisa dipulihkan oleh Super Admin setelah verifikasi manual.');
        }

        DB::transaction(function () use ($data, $schoolId, $currentUserId, $school) {
            // Hapus data tenant ini saja (bukan truncate global).
            DB::table('attendances')->where('school_id', $schoolId)->delete();
            DB::table('students')->where('school_id', $schoolId)->delete();
            DB::table('sihadir_users')->where('school_id', $schoolId)->where('id', '!=', $currentUserId)->delete();

            if (isset($data['schools'][0])) {
                $row = (array) $data['schools'][0];
                unset($row['id'], $row['platform'], $row['kode'], $row['created_at'], $row['updated_at']);
                $school->fill($row);
                $school->id = $schoolId;
                $school->save();
            } elseif (isset($data['school_settings'][0])) {
                // Kompatibilitas backup lama
                $row = (array) $data['school_settings'][0];
                unset($row['id'], $row['created_at'], $row['updated_at']);
                $school->fill($row);
                $school->save();
            }

            $userIdMap = $this->insertTenantUsers($data['sihadir_users'] ?? [], $schoolId, $currentUserId);
            $studentIdMap = $this->insertTenantStudents($data['students'] ?? [], $schoolId);
            $this->insertTenantAttendances($data['attendances'] ?? [], $schoolId, $studentIdMap, $userIdMap, $currentUserId);
        });

        return back()->with('success', 'Data sekolah berhasil direstore dari backup. Data sekolah lain tidak terpengaruh.');
    }

    private function insertTenantUsers(array $rows, int $schoolId, int $currentUserId): array
    {
        $rows = json_decode(json_encode($rows), true);
        $map = [];
        $currentUsername = DB::table('sihadir_users')->where('id', $currentUserId)->value('username');
        foreach ($rows as $r) {
            $r = (array) $r;
            $oldId = (int) ($r['id'] ?? 0);
            if ($oldId === $currentUserId || (($r['username'] ?? null) === $currentUsername && $currentUsername !== null)) {
                if ($oldId) $map[$oldId] = $currentUserId;
                continue;
            }
            unset($r['id']);
            $r['school_id'] = $schoolId;

            $existingId = DB::table('sihadir_users')
                ->where('school_id', $schoolId)
                ->where('username', $r['username'] ?? '')
                ->value('id');
            if ($existingId) {
                DB::table('sihadir_users')->where('id', $existingId)->update($r);
                if ($oldId) $map[$oldId] = (int) $existingId;
                continue;
            }

            $newId = DB::table('sihadir_users')->insertGetId($r);
            if ($oldId) $map[$oldId] = (int) $newId;
        }
        return $map;
    }

    private function insertTenantStudents(array $rows, int $schoolId): array
    {
        $rows = json_decode(json_encode($rows), true);
        $map = [];
        foreach ($rows as $r) {
            $r = (array) $r;
            $oldId = (int) ($r['id'] ?? 0);
            unset($r['id']);
            $r['school_id'] = $schoolId;

            $existingId = DB::table('students')
                ->where('school_id', $schoolId)
                ->where('nisn', $r['nisn'] ?? '')
                ->value('id');
            if ($existingId) {
                DB::table('students')->where('id', $existingId)->update($r);
                if ($oldId) $map[$oldId] = (int) $existingId;
                continue;
            }

            $newId = DB::table('students')->insertGetId($r);
            if ($oldId) $map[$oldId] = (int) $newId;
        }
        return $map;
    }

    private function insertTenantAttendances(array $rows, int $schoolId, array $studentIdMap, array $userIdMap, int $currentUserId): void
    {
        $rows = json_decode(json_encode($rows), true);
        foreach (array_chunk($rows, 300) as $chunk) {
            $payload = [];
            foreach ($chunk as $r) {
                $r = (array) $r;
                $oldStudentId = (int) ($r['student_id'] ?? 0);
                $newStudentId = $studentIdMap[$oldStudentId] ?? null;
                if (! $newStudentId) {
                    continue;
                }
                $oldRecorder = isset($r['recorded_by']) ? (int) $r['recorded_by'] : null;
                $r['student_id'] = $newStudentId;
                $r['school_id'] = $schoolId;
                $r['recorded_by'] = $oldRecorder ? ($userIdMap[$oldRecorder] ?? $currentUserId) : null;
                unset($r['id']);
                $payload[] = $r;
            }
            if (!empty($payload)) {
                DB::table('attendances')->upsert(
                    $payload,
                    ['student_id', 'tanggal'],
                    ['school_id', 'status', 'jam_datang', 'jam_pulang', 'catatan', 'recorded_by', 'updated_at']
                );
            }
        }
    }

    private function school(): School
    {
        $school = app(TenantContext::class)->school();
        if (! $school) {
            abort(404, 'Konteks sekolah tidak ditemukan.');
        }
        return $school;
    }
}
