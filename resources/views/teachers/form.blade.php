@extends('layouts.app')
@section('content')
@php $title = ($mode === 'edit' ? 'Edit' : 'Tambah') . ' Akun'; $subtitle = 'Akun Operator / Guru Kelas'; @endphp

<div class="max-w-3xl">
    <div class="card p-6">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900">{{ $mode === 'edit' ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna' }}</h2>
            <p class="text-sm text-slate-500">Operator dapat membuat akun Guru Kelas dan menentukan kelas ampuannya.</p>
        </div>

        <form method="POST" action="{{ $mode === 'edit' ? route('teachers.update', $teacher) : route('teachers.store') }}" class="space-y-5">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="label">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $teacher->nama) }}" class="input" required placeholder="Nama guru/operator">
                </div>
                <div>
                    <label class="label">NIP (opsional)</label>
                    <input type="text" name="nip" value="{{ old('nip', $teacher->nip) }}" class="input" placeholder="NIP">
                </div>
                <div>
                    <label class="label">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username', $teacher->username) }}" class="input" required placeholder="username (tanpa spasi)">
                </div>
                <div>
                    <label class="label">Password {{ $mode === 'edit' ? '(kosongkan jika tidak diubah)' : '' }} <span class="text-rose-500">{{ $mode === 'create' ? '*' : '' }}</span></label>
                    <input type="text" name="password" class="input" {{ $mode === 'create' ? 'required' : '' }} minlength="6" placeholder="Min. 6 karakter">
                </div>
                <div>
                    <label class="label">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" class="input" required>
                        <option value="GURU" {{ old('role', $teacher->role) === 'GURU' ? 'selected' : '' }}>GURU (Guru Kelas)</option>
                        <option value="OPERATOR" {{ old('role', $teacher->role) === 'OPERATOR' ? 'selected' : '' }}>OPERATOR (Admin Sekolah)</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Kelas Ampuan <span class="text-slate-400 font-normal">(bisa lebih dari satu / kelas paralel)</span></label>
                    @php
                        $selected = old('kelas_ampuan', $teacher->kelasAmpuanList());
                        if (!is_array($selected)) $selected = array_filter(array_map('trim', explode(',', (string)$selected)));
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-3 border border-slate-200 rounded-xl bg-slate-50">
                        @foreach($kelasOptions as $k)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="kelas_ampuan[]" value="{{ $k }}" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    {{ in_array((string)$k, array_map('strval', $selected), true) ? 'checked' : '' }}>
                                <span>Kelas {{ $k }}</span>
                            </label>
                        @endforeach
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="kelas_ampuan[]" value="ALL" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                {{ in_array('ALL', array_map('strval', $selected), true) ? 'checked' : '' }}>
                            <span>ALL (Semua Kelas)</span>
                        </label>
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Untuk kelas paralel, centang lebih dari satu (contoh: <b>1A</b> dan <b>1B</b>). Guru akan bisa mengakses semua kelas yang dicentang.</p>
                    <div class="mt-3">
                        <label class="label">Tambah kelas paralel / kelas lain (opsional)</label>
                        <input type="text" name="kelas_ampuan_text" value="{{ old('kelas_ampuan_text') }}" class="input" placeholder="Contoh: 1A,1B,6A (pisahkan dengan koma)">
                        <p class="text-xs text-slate-500 mt-1">Gunakan ini jika nama kelas paralel belum ada di daftar (mis. 1A, 1B, 2A). Bisa ketik lebih dari satu, pisahkan koma.</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="btn btn-primary">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Akun' }}</button>
                <a href="{{ route('teachers.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
