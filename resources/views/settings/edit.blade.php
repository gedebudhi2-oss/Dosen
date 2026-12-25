@extends('layouts.app')
@section('content')
@php $title = 'Pengaturan Sekolah'; $subtitle = 'Identitas sekolah, jam, dan template WhatsApp'; @endphp

<div class="space-y-6">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Identitas Sekolah</h2>
            <p class="text-sm text-slate-500 mb-5">Data ini dipakai otomatis pada kop surat, laporan, sertifikat, dan pesan WhatsApp.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="label">Nama Aplikasi <span class="text-rose-500">*</span></label>
                    <input type="text" name="app_name" value="{{ old('app_name', $setting->app_name) }}" class="input" required placeholder="Contoh: SICAKRA">
                </div>

                <div>
                    <label class="label">Zona Waktu <span class="text-rose-500">*</span></label>
                    <select name="timezone" class="input" required>
                        @foreach(\App\Models\School::timezoneOptions() as $value => $label)
                            <option value="{{ $value }}" {{ old('timezone', $setting->timezone) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Dipakai untuk tanggal absensi, jam scan, jam pada pesan WA, dan kop laporan.</p>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Nama Sekolah <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $setting->nama_sekolah) }}" class="input" required>
                </div>
                <div>
                    <label class="label">NPSN</label>
                    <input type="text" name="npsn" value="{{ old('npsn', $setting->npsn) }}" class="input">
                </div>
                <div>
                    <label class="label">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', $setting->tahun_ajaran) }}" class="input" placeholder="Contoh: 2025/2026">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Alamat Sekolah</label>
                    <textarea name="alamat" rows="2" class="input">{{ old('alamat', $setting->alamat) }}</textarea>
                </div>
                <div>
                    <label class="label">Kota</label>
                    <input type="text" name="kota" value="{{ old('kota', $setting->kota) }}" class="input" placeholder="Contoh: Mataram">
                </div>
                <div>
                    <label class="label">Instansi / Kop Surat</label>
                    <input type="text" name="pemerintah_daerah" value="{{ old('pemerintah_daerah', $setting->pemerintah_daerah) }}" class="input" placeholder="Contoh: Pemerintah Kota Mataram">
                </div>
                <div>
                    <label class="label">Nama Kepala Sekolah</label>
                    <input type="text" name="kepala_sekolah" value="{{ old('kepala_sekolah', $setting->kepala_sekolah) }}" class="input">
                </div>
                <div>
                    <label class="label">NIP Kepala Sekolah</label>
                    <input type="text" name="nip_kepsek" value="{{ old('nip_kepsek', $setting->nip_kepsek) }}" class="input">
                </div>
                <div>
                    <label class="label">Semester Aktif</label>
                    <select name="semester" class="input">
                        <option value="Semester 1" {{ old('semester', $setting->semester) === 'Semester 1' ? 'selected' : '' }}>Semester 1 (Juli–Desember)</option>
                        <option value="Semester 2" {{ old('semester', $setting->semester) === 'Semester 2' ? 'selected' : '' }}>Semester 2 (Januari–Juni)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Jam Masuk</label>
                        <input type="time" name="jam_masuk" value="{{ old('jam_masuk', $setting->jam_masuk ? substr($setting->jam_masuk,0,5) : '') }}" class="input">
                    </div>
                    <div>
                        <label class="label">Jam Pulang</label>
                        <input type="time" name="jam_pulang" value="{{ old('jam_pulang', $setting->jam_pulang ? substr($setting->jam_pulang,0,5) : '') }}" class="input">
                    </div>
                </div>

                @if(auth()->user()->isSuperAdmin())
                <div class="md:col-span-2 border-t border-slate-100 pt-4">
                    <label class="label">Logo Sekolah</label>
                    <p class="text-xs text-slate-500 mb-2">Hanya Super Admin yang dapat mengganti logo sekolah.</p>
                    <div class="flex items-start gap-4">
                        @if($setting->logo_url)
                            <img src="{{ $setting->logo_url }}" alt="Logo sekolah" class="w-16 h-16 rounded-xl object-contain border border-slate-200 bg-white p-1">
                        @else
                            <div class="w-16 h-16 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-[10px] text-slate-400 text-center">Belum<br>ada logo</div>
                        @endif
                        <div class="flex-1">
                            <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                            <p class="text-xs text-slate-500 mt-1">Format JPG/PNG/WebP, maks. 2 MB.</p>
                            @if($setting->logo_path)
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

        @if(auth()->user()->isSuperAdmin())
        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Gambar Halaman Login</h2>
            <p class="text-sm text-slate-500 mb-1">Gambar ini tampil pada panel kiri halaman login. Jika belum diunggah, gambar bawaan aplikasi yang ditampilkan.</p>
            <p class="text-xs text-slate-500 mb-4">Hanya Super Admin yang dapat mengganti gambar login.</p>
            <div class="flex flex-col sm:flex-row items-start gap-5">
                <img src="{{ $setting->login_image_url ?? asset('images/login-default.svg') }}" alt="Pratinjau gambar halaman login" class="w-full sm:w-48 h-36 rounded-xl object-cover border border-slate-200 bg-slate-100 shadow-sm">
                <div class="flex-1 space-y-2">
                    <label class="label">Unggah Gambar Baru</label>
                    <input type="file" name="login_image" accept=".jpg,.jpeg,.png,.webp,image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-xs text-slate-500">Format JPG/PNG/WebP, maks. 5 MB. Disarankan ukuran potret minimal 1000 × 1200 px agar tampil optimal di layar penuh.</p>
                    @if($setting->login_image_path)
                        <label class="inline-flex items-center gap-2 mt-1 text-xs text-rose-700">
                            <input type="checkbox" name="remove_login_image" value="1" class="rounded border-slate-300 text-rose-600">
                            Hapus gambar &amp; kembali ke gambar bawaan saat disimpan
                        </label>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Template Pesan WhatsApp</h2>
            <p class="text-sm text-slate-500 mb-4">Gunakan placeholder berikut agar pesan otomatis terisi: <code class="bg-slate-100 px-1 rounded">{nama_ortu}</code>, <code class="bg-slate-100 px-1 rounded">{nama_siswa}</code>, <code class="bg-slate-100 px-1 rounded">{kelas}</code>, <code class="bg-slate-100 px-1 rounded">{tanggal}</code>, <code class="bg-slate-100 px-1 rounded">{status}</code>, <code class="bg-slate-100 px-1 rounded">{jam}</code>, <code class="bg-slate-100 px-1 rounded">{nama_sekolah}</code>, <code class="bg-slate-100 px-1 rounded">{catatan}</code>.</p>
            <textarea name="wa_template" rows="7" class="input font-mono text-sm">{{ old('wa_template', $setting->wa_template) }}</textarea>
            <div class="mt-4 flex items-center gap-3">
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card p-6">
            <h3 class="font-bold text-slate-900 mb-1">Backup Data</h3>
            <p class="text-sm text-slate-500 mb-4">Unduh backup data (pengaturan, akun, siswa, absensi) dalam format JSON.</p>
            <a href="{{ route('settings.backup') }}" class="btn btn-navy">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Backup
            </a>
        </div>
        <div class="card p-6">
            <h3 class="font-bold text-slate-900 mb-1">Restore Data</h3>
            <p class="text-sm text-slate-500 mb-4">Pulihkan data dari file backup JSON. <span class="text-rose-600 font-medium">Data saat ini akan diganti.</span></p>
            <form method="POST" action="{{ route('settings.restore') }}" enctype="multipart/form-data" onsubmit="return confirm('Restore akan mengganti data saat ini. Lanjutkan?')" class="space-y-3">
                @csrf
                <input type="file" name="backup_file" accept=".json" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold file:text-slate-700 hover:file:bg-slate-200" required>
                <button type="submit" class="btn btn-outline border-rose-300 text-rose-700 hover:bg-rose-50">Restore Backup</button>
            </form>
        </div>
    </div>
</div>
@endsection


