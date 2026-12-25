@extends('layouts.app')
@section('content')
@php $title = 'Kelola Guru & Akun'; $subtitle = 'Manajemen akun Operator dan Guru Kelas'; @endphp

<div class="space-y-6">
    <div class="card p-5">
        <div class="flex flex-col md:flex-row md:items-end gap-4 justify-between">
            <form method="GET" action="{{ route('teachers.index') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
                <div class="flex-1">
                    <label class="label">Cari akun (nama / username / NIP / kelas)</label>
                    <input type="text" name="q" value="{{ $q }}" class="input" placeholder="Cari...">
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-navy">Cari</button>
                    <a href="{{ route('teachers.index') }}" class="btn btn-outline">Reset</a>
                </div>
            </form>
            <a href="{{ route('teachers.create') }}" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Akun
            </a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">Daftar Akun Pengguna</h2>
            <p class="text-xs text-slate-500 mt-0.5">Operator dapat membuat akun Guru Kelas dan mereset password.</p>
        </div>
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
                    @forelse($teachers as $t)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $t->nama }}</div>
                                @if($t->id === auth()->id()) <span class="text-[11px] text-emerald-700 font-medium">(Akun Anda)</span> @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $t->nip ?: '-' }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $t->username }}</td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $t->role === 'OPERATOR' ? 'bg-navy-900 text-white' : 'bg-emerald-100 text-emerald-700' }}" style="{{ $t->role==='OPERATOR' ? 'background:#162a4a;color:#fff;' : '' }}">{{ $t->role }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                @php $kelasList = $t->kelasAmpuanList(); @endphp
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
                                            <form method="POST" action="{{ route('teachers.reset-password', $t) }}" class="space-y-2">
                                                @csrf
                                                <label class="label">Password baru untuk {{ $t->username }}</label>
                                                <input type="text" name="password" class="input !py-2" minlength="6" placeholder="Min. 6 karakter" required>
                                                <button class="btn btn-gold w-full justify-center !py-2">Simpan Password</button>
                                            </form>
                                        </div>
                                    </details>
                                    <a href="{{ route('teachers.edit', $t) }}" class="px-2.5 py-1.5 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50 text-xs font-semibold">Edit</a>
                                    @if($t->id !== auth()->id())
                                    <form action="{{ route('teachers.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $t->nama }}?')">
                                        @csrf @method('DELETE')
                                        <button class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Hapus</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($teachers->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">{{ $teachers->links() }}</div>
        @endif
    </div>
</div>
@endsection