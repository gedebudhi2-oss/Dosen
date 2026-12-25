<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SihadirUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SchoolController extends Controller
{
    public function index()
    {
        $schools = School::query()
            ->withCount(['users', 'students'])
            ->orderByDesc('platform')
            ->orderBy('nama_sekolah')
            ->get();

        return view('platform.schools.index', compact('schools'));
    }

    public function create()
    {
        return view('platform.schools.form', ['school' => new School(), 'mode' => 'create']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', Rule::notIn(['www', 'app', 'admin']), 'unique:schools,kode'],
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
            'aktif' => ['nullable', 'boolean'],

            'operator_nama' => ['required', 'string', 'max:120'],
            'operator_username' => ['required', 'string', 'max:50', 'alpha_dash'],
            'operator_password' => ['required', 'string', 'min:6'],
            'operator_nip' => ['nullable', 'string', 'max:30'],
        ]);

        \DB::transaction(function () use ($data, $request) {
            $school = School::create([
                'kode' => strtolower($data['kode']),
                'app_name' => $data['app_name'],
                'nama_sekolah' => $data['nama_sekolah'],
                'npsn' => $data['npsn'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'kota' => $data['kota'] ?? null,
                'pemerintah_daerah' => $data['pemerintah_daerah'] ?? null,
                'kepala_sekolah' => $data['kepala_sekolah'] ?? null,
                'nip_kepsek' => $data['nip_kepsek'] ?? null,
                'tahun_ajaran' => $data['tahun_ajaran'] ?? null,
                'semester' => $data['semester'],
                'jam_masuk' => $data['jam_masuk'] ?? null,
                'jam_pulang' => $data['jam_pulang'] ?? null,
                'timezone' => $data['timezone'],
                'wa_template' => "Yth. Bapak/Ibu {nama_ortu}, wali dari {nama_siswa} (Kelas {kelas}).\n\nKami informasikan bahwa putra/putri Bapak/Ibu pada {tanggal} tercatat *{status}* pukul {jam} di {nama_sekolah}.\n\nCatatan: {catatan}\n\nTerima kasih atas perhatian dan kerja samanya.\n— {nama_sekolah}",
                'aktif' => $request->boolean('aktif', true),
                'platform' => false,
            ]);

            SihadirUser::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'nama' => $data['operator_nama'],
                'username' => $data['operator_username'],
                'password' => Hash::make($data['operator_password']),
                'role' => 'OPERATOR',
                'nip' => $data['operator_nip'] ?? null,
                'kelas_ampuan' => 'ALL',
            ]);
        });

        return redirect()->route('platform.schools.index')->with('success', 'Sekolah berhasil dibuat beserta akun operator.');
    }

    public function edit(School $school)
    {
        return view('platform.schools.form', compact('school') + ['mode' => 'edit']);
    }

    public function update(Request $request, School $school)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', Rule::notIn(['www', 'app', 'admin']), Rule::unique('schools', 'kode')->ignore($school->id)],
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
            'aktif' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        if ($school->platform) {
            $data['kode'] = $school->kode;
            $data['aktif'] = true;
        } else {
            $data['aktif'] = $request->boolean('aktif', false);
        }

        if ($request->boolean('remove_logo')) {
            $old = $school->logo_path;
            $data['logo_path'] = null;
            if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
            }
        }
        if ($request->hasFile('logo')) {
            $old = $school->logo_path;
            $data['logo_path'] = $request->file('logo')->store('school-logos/' . $school->id, 'public');
            if ($old && !str_starts_with($old, 'http') && !str_starts_with($old, '/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
            }
        }

        unset($data['logo'], $data['remove_logo']);
        $school->update($data);

        return redirect()->route('platform.schools.index')->with('success', 'Data sekolah berhasil diperbarui.');
    }

    public function impersonate(Request $request, School $school)
    {
        if ($school->platform) {
            return back()->with('error', 'Tenant pusat tidak bisa diimpersonasi.');
        }
        if (! $school->aktif) {
            return back()->with('error', 'Sekolah nonaktif tidak bisa diimpersonasi.');
        }

        $request->session()->put('impersonated_school_id', $school->id);
        $request->session()->put('tenant_school_id', $school->id);

        return redirect()->route('dashboard')->with('success', 'Mode impersonasi aktif: ' . $school->nama_sekolah);
    }

    public function stopImpersonate(Request $request)
    {
        $request->session()->forget(['impersonated_school_id', 'tenant_school_id']);
        return redirect()->route('platform.schools.index')->with('success', 'Mode impersonasi dihentikan.');
    }
}
