@extends('layouts.app')
@section('content')
@php $title = 'Pusat / Super Admin'; $subtitle = 'Kelola semua sekolah dalam satu aplikasi'; @endphp

<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Daftar Sekolah</h2>
            <p class="text-sm text-slate-500">Setiap sekolah punya data siswa, absensi, guru, dan pengaturan sendiri. Login memakai <b>kode sekolah</b> + username.</p>
        </div>
        <a href="{{ route('platform.schools.create') }}" class="btn btn-primary">+ Tambah Sekolah</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Kode</th>
                        <th class="px-4 py-3 text-left font-semibold">Sekolah</th>
                        <th class="px-4 py-3 text-left font-semibold">Kota/TZ</th>
                        <th class="px-4 py-3 text-right font-semibold">User</th>
                        <th class="px-4 py-3 text-right font-semibold">Siswa</th>
                        <th class="px-4 py-3 text-center font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($schools as $school)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-mono text-xs">{{ $school->kode }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $school->nama_sekolah }}</div>
                                <div class="text-xs text-slate-500">{{ $school->app_name }} {{ $school->platform ? '• PLATFORM' : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $school->kota ?: '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $school->timezone }}</div>
                            </td>
                            <td class="px-4 py-3 text-right">{{ $school->users_count }}</td>
                            <td class="px-4 py-3 text-right">{{ $school->students_count }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($school->aktif)
                                    <span class="badge bg-emerald-100 text-emerald-700">Aktif</span>
                                @else
                                    <span class="badge bg-slate-200 text-slate-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2 flex-wrap">
                                    <a href="{{ route('platform.schools.edit', $school) }}" class="btn btn-outline !py-2 !px-3">Edit</a>
                                    @if(! $school->platform)
                                    <a href="{{ route('platform.schools.users.index', $school) }}" class="btn btn-outline !py-2 !px-3">Kelola Akun</a>
                                    <form method="POST" action="{{ route('platform.schools.impersonate', $school) }}">
                                        @csrf
                                        <button class="btn btn-navy !py-2 !px-3">Masuk sebagai Sekolah</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
