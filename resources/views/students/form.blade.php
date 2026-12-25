@extends('layouts.app')
@section('content')
@php $title = ($mode === 'edit' ? 'Edit' : 'Tambah') . ' Siswa'; $subtitle = 'Form data siswa'; @endphp

<div class="max-w-3xl">
    <div class="card p-6">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900">{{ $mode === 'edit' ? 'Edit Data Siswa' : 'Tambah Siswa Baru' }}</h2>
            <p class="text-sm text-slate-500">Isi data siswa dengan lengkap. Nomor WA orang tua digunakan untuk notifikasi kehadiran.</p>
        </div>

        <form method="POST" action="{{ $mode === 'edit' ? route('students.update', $student) : route('students.store') }}" class="space-y-5">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="label">NISN <span class="text-rose-500">*</span></label>
                    <input type="text" name="nisn" value="{{ old('nisn', $student->nisn) }}" class="input" required placeholder="Nomor Induk Siswa Nasional">
                </div>
                <div>
                    <label class="label">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $student->nama) }}" class="input" required placeholder="Nama siswa">
                </div>
                <div>
                    <label class="label">Kelas <span class="text-rose-500">*</span></label>
                    <select name="kelas" class="input" required>
                        @foreach($kelasOptions as $k)
                            <option value="{{ $k }}" {{ (string)old('kelas', $student->kelas ?: ($kelasOptions[0] ?? '1')) === (string)$k ? 'selected' : '' }}>Kelas {{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Jenis Kelamin <span class="text-rose-500">*</span></label>
                    <select name="jk" class="input" required>
                        <option value="L" {{ old('jk', $student->jk) === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                        <option value="P" {{ old('jk', $student->jk) === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                    </select>
                </div>
                <div>
                    <label class="label">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_ortu" value="{{ old('nama_ortu', $student->nama_ortu) }}" class="input" placeholder="Nama orang tua/wali">
                </div>
                <div>
                    <label class="label">No. WhatsApp Orang Tua</label>
                    <input type="text" name="no_wa_ortu" value="{{ old('no_wa_ortu', $student->no_wa_ortu) }}" class="input" placeholder="Contoh: 081234567890">
                    <p class="text-xs text-slate-500 mt-1">Format bebas (08... / 62...). Sistem akan menormalkan ke format 62.</p>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="btn btn-primary">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>
                <a href="{{ route('students.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
