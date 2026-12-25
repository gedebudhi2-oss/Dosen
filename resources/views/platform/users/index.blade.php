@extends('layouts.app')
@section('content')
@php $title = 'Akun Sekolah'; $subtitle = $school->nama_sekolah . ' (' . $school->kode . ')'; @endphp

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <a href="{{ route('platform.schools.index') }}" class="text-sm text-emerald-700 hover:underline">&larr; Kembali ke daftar sekolah</a>
            <h2 class="text-xl font-bold text-slate-900 mt-1">Kelola Akun - {{ $school->nama_sekolah }}</h2>
            <p class="text-sm text-slate-500">Super admin bisa melihat dan mengubah username/password akun Operator & Guru sekolah ini.</p>
        </div>
        <a href="{{ route('platform.schools.users.create', $school) }}" class="btn btn-primary">+ Tambah Akun</a>
    </div>

    <div class="card p-5">
        <form method="GET" action="{{ route('platform.schools.users.index', $school) }}" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <label class="label">Cari akun (nama / username / NIP / kelas)</label>
                <input type="text" name="q" value="{{ $q }}" class="input" placeholder="Cari...">
            </div>
            <div class="flex items-end gap-2">
                <button class="btn btn-navy">Cari</button>
                <a href="{{ route('platform.schools.users.index', $school) }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Nama</th>
                        <th class="px-4 py-3 text-left font-semibold">NIP</th>
                        <th class="px-4 py-3 text-left font-semibold">Username</th>
                        <th class="px-4 py-3 text-left font-semibold">Role</th>
                        <th class="px-4 py-3 text-left font-semibold">Kelas Ampuan</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $u->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->nip ?: '-' }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $u->username }}</td>
                            <td class="px-4 py-3">
                                <span class="badge" style="{{ $u->role==='OPERATOR' ? 'background:#162a4a;color:#fff;' : 'background:#d1fae5;color:#047857;' }}">{{ $u->role }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                @php $kelasList = $u->kelasAmpuanList(); @endphp
                                @if(empty($kelasList))
                                    -
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($kelasList as $k)
                                            <span class="badge bg-slate-100 text-slate-700">{{ $k === 'ALL' ? 'ALL' : 'Kelas '.$k }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2 flex-wrap">
                                    <details class="relative">
                                        <summary class="list-none cursor-pointer px-2.5 py-1.5 rounded-lg border border-amber-200 text-amber-700 hover:bg-amber-50 text-xs font-semibold">Reset Password</summary>
                                        <div class="absolute right-0 mt-2 w-72 bg-white border border-slate-200 rounded-xl shadow-lg p-3 z-10">
                                            <form method="POST" action="{{ route('platform.schools.users.reset-password', [$school, $u]) }}" class="space-y-2">
                                                @csrf
                                                <label class="label">Password baru untuk {{ $u->username }}</label>
                                                <input type="text" name="password" class="input !py-2" minlength="6" placeholder="Min. 6 karakter" required>
                                                <button class="btn btn-gold w-full justify-center !py-2">Simpan Password</button>
                                            </form>
                                        </div>
                                    </details>
                                    <a href="{{ route('platform.schools.users.edit', [$school, $u]) }}" class="px-2.5 py-1.5 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50 text-xs font-semibold">Edit</a>
                                    <form action="{{ route('platform.schools.users.destroy', [$school, $u]) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $u->nama }}?')">
                                        @csrf @method('DELETE')
                                        <button class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada akun untuk sekolah ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
