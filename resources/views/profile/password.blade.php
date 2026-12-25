@extends('layouts.app')
@section('content')
@php
    $title = 'Ganti Password';
    $subtitle = 'Perbarui password akun Anda';
@endphp

<div class="max-w-xl">
    <div class="card p-6">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-900">Ganti Password</h2>
            <p class="text-sm text-slate-500 mt-1">Untuk keamanan, masukkan password saat ini lalu password baru.</p>
        </div>

        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="label">Username</label>
                <input type="text" class="input bg-slate-50 text-slate-600" value="{{ $user->username }}" disabled>
            </div>

            <div>
                <label class="label">Password Saat Ini <span class="text-rose-500">*</span></label>
                <input type="password" name="current_password" class="input" required autocomplete="current-password">
                @error('current_password')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="label">Password Baru <span class="text-rose-500">*</span></label>
                <input type="password" name="password" class="input" required minlength="6" autocomplete="new-password" placeholder="Minimal 6 karakter">
                @error('password')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="label">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
                <input type="password" name="password_confirmation" class="input" required minlength="6" autocomplete="new-password">
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button type="submit" class="btn btn-primary">Simpan Password</button>
                <a href="{{ url()->previous() ?: route('dashboard') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
