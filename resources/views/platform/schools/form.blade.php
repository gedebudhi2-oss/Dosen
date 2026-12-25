@extends('layouts.app')
@section('content')
@php $title = $mode === 'create' ? 'Tambah Sekolah' : 'Edit Sekolah'; $subtitle = 'Konfigurasi tenant sekolah'; @endphp

<div class="max-w-5xl space-y-6">
    <form method="POST" action="{{ $mode === 'create' ? route('platform.schools.store') : route('platform.schools.update', $school) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif

        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Identitas Sekolah</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="label">Kode Sekolah (subdomain/login) <span class="text-rose-500">*</span></label>
                    <input name="kode" class="input" value="{{ old('kode', $school->kode) }}" required {{ $school->platform ? 'readonly' : '' }} placeholder="contoh: sdn36">
                    <p class="text-xs text-slate-500 mt-1">Dipakai sebagai kode login dan subdomain.</p>
                </div>
                <div>
                    <label class="label">Nama Aplikasi</label>
                    <input name="app_name" class="input" value="{{ old('app_name', $school->app_name ?: 'SICAKRA') }}" required>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Nama Sekolah <span class="text-rose-500">*</span></label>
                    <input name="nama_sekolah" class="input" value="{{ old('nama_sekolah', $school->nama_sekolah) }}" required>
                </div>
                <div><label class="label">NPSN</label><input name="npsn" class="input" value="{{ old('npsn', $school->npsn) }}"></div>
                <div><label class="label">Tahun Ajaran</label><input name="tahun_ajaran" class="input" value="{{ old('tahun_ajaran', $school->tahun_ajaran) }}" placeholder="2025/2026"></div>
                <div class="md:col-span-2"><label class="label">Alamat</label><textarea name="alamat" class="input" rows="2">{{ old('alamat', $school->alamat) }}</textarea></div>
                <div><label class="label">Kota</label><input name="kota" class="input" value="{{ old('kota', $school->kota) }}"></div>
                <div><label class="label">Instansi/Kop</label><input name="pemerintah_daerah" class="input" value="{{ old('pemerintah_daerah', $school->pemerintah_daerah) }}"></div>
                <div><label class="label">Kepala Sekolah</label><input name="kepala_sekolah" class="input" value="{{ old('kepala_sekolah', $school->kepala_sekolah) }}"></div>
                <div><label class="label">NIP Kepsek</label><input name="nip_kepsek" class="input" value="{{ old('nip_kepsek', $school->nip_kepsek) }}"></div>
                <div>
                    <label class="label">Semester</label>
                    <select name="semester" class="input">
                        <option value="Semester 1" {{ old('semester', $school->semester) === 'Semester 1' ? 'selected' : '' }}>Semester 1</option>
                        <option value="Semester 2" {{ old('semester', $school->semester) === 'Semester 2' ? 'selected' : '' }}>Semester 2</option>
                    </select>
                </div>
                <div>
                    <label class="label">Timezone</label>
                    <select name="timezone" class="input" required>
                        @foreach(\App\Models\School::timezoneOptions() as $value => $label)
                            <option value="{{ $value }}" {{ old('timezone', $school->timezone ?: config('app.timezone')) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label">Jam Masuk</label><input type="time" name="jam_masuk" class="input" value="{{ old('jam_masuk', $school->jam_masuk ? substr($school->jam_masuk,0,5) : '') }}"></div>
                <div><label class="label">Jam Pulang</label><input type="time" name="jam_pulang" class="input" value="{{ old('jam_pulang', $school->jam_pulang ? substr($school->jam_pulang,0,5) : '') }}"></div>
                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="aktif" value="1" class="rounded border-slate-300 text-emerald-600" {{ old('aktif', $school->aktif ?? true) ? 'checked' : '' }} {{ $school->platform ? 'disabled' : '' }}>
                        Sekolah aktif
                    </label>
                </div>

                @if($mode === 'edit')
                <div class="md:col-span-2 border-t border-slate-100 pt-4">
                    <label class="label">Logo Sekolah (khusus Super Admin)</label>
                    <div class="flex items-start gap-4">
                        @if($school->logo_url)
                            <img src="{{ $school->logo_url }}" alt="Logo sekolah" class="w-16 h-16 rounded-xl object-contain border border-slate-200 bg-white p-1">
                        @else
                            <div class="w-16 h-16 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-[10px] text-slate-400 text-center">Belum<br>ada logo</div>
                        @endif
                        <div class="flex-1">
                            <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                            <p class="text-xs text-slate-500 mt-1">Format JPG/PNG/WebP, maks. 2 MB. Logo dipakai di kop/laporan sekolah.</p>
                            @if($school->logo_path)
                                <label class="inline-flex items-center gap-2 mt-2 text-xs text-rose-700">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-rose-600">
                                    Hapus logo saat disimpan
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        @if($mode === 'create')
        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Akun Operator Awal</h2>
            <p class="text-sm text-slate-500 mb-4">Akun ini dipakai admin sekolah untuk login pertama.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="label">Nama Operator <span class="text-rose-500">*</span></label><input name="operator_nama" class="input" value="{{ old('operator_nama') }}" required></div>
                <div><label class="label">NIP (opsional)</label><input name="operator_nip" class="input" value="{{ old('operator_nip') }}"></div>
                <div><label class="label">Username <span class="text-rose-500">*</span></label><input name="operator_username" class="input" value="{{ old('operator_username') }}" required></div>
                <div><label class="label">Password <span class="text-rose-500">*</span></label><input type="password" name="operator_password" class="input" required minlength="6"></div>
            </div>
        </div>
        @endif

        <div class="flex items-center gap-3">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('platform.schools.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
