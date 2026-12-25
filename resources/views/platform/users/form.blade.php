@extends('layouts.app')
@section('content')
@php $title = ($mode === 'edit' ? 'Edit' : 'Tambah') . ' Akun Sekolah'; $subtitle = $school->nama_sekolah; @endphp

<div class="max-w-3xl">
    <div class="mb-4">
        <a href="{{ route('platform.schools.users.index', $school) }}" class="text-sm text-emerald-700 hover:underline">&larr; Kembali ke daftar akun</a>
    </div>
    <div class="card p-6">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900">{{ $mode === 'edit' ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna' }}</h2>
            <p class="text-sm text-slate-500">Sekolah: <span class="font-semibold text-slate-700">{{ $school->nama_sekolah }}</span> ({{ $school->kode }})</p>
        </div>

        <form method="POST" action="{{ $mode === 'edit' ? route('platform.schools.users.update', [$school, $userAccount]) : route('platform.schools.users.store', $school) }}" class="space-y-5">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="label">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $userAccount->nama) }}" class="input" required placeholder="Nama operator/guru">
                </div>
                <div>
                    <label class="label">NIP (opsional)</label>
                    <input type="text" name="nip" value="{{ old('nip', $userAccount->nip) }}" class="input" placeholder="NIP">
                </div>
                <div>
                    <label class="label">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username', $userAccount->username) }}" class="input" required placeholder="username (tanpa spasi)">
                </div>
                <div>
                    <label class="label">Password {{ $mode === 'edit' ? '(kosongkan jika tidak diubah)' : '' }} <span class="text-rose-500">{{ $mode === 'create' ? '*' : '' }}</span></label>
                    <input type="text" name="password" class="input" {{ $mode === 'create' ? 'required' : '' }} minlength="6" placeholder="Min. 6 karakter">
                </div>
                <div>
                    <label class="label">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" class="input" required>
                        <option value="GURU" {{ old('role', $userAccount->role) === 'GURU' ? 'selected' : '' }}>GURU (Guru Kelas)</option>
                        <option value="OPERATOR" {{ old('role', $userAccount->role) === 'OPERATOR' ? 'selected' : '' }}>OPERATOR (Admin Sekolah)</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Kelas Ampuan <span class="text-slate-400 font-normal">(bisa lebih dari satu / kelas paralel)</span></label>
                    @php
                        $selected = old('kelas_ampuan', $userAccount->kelasAmpuanList());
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
                    <div class="mt-3">
                        <label class="label">Tambah kelas paralel / kelas lain (opsional)</label>
                        <input type="text" name="kelas_ampuan_text" value="{{ old('kelas_ampuan_text') }}" class="input" placeholder="Contoh: 1A,1B,6A (pisahkan dengan koma)">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="btn btn-primary">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Akun' }}</button>
                <a href="{{ route('platform.schools.users.index', $school) }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
