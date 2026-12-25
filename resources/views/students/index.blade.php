@extends('layouts.app')
@section('content')
@php $title = 'Data Siswa'; $subtitle = 'Kelola data siswa dan nomor WA orang tua'; @endphp

<div class="space-y-6">
    <div class="card p-5">
        <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
            <form method="GET" action="{{ route('students.index') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
                <div class="w-full sm:w-48">
                    <label class="label">Kelas</label>
                    <select name="kelas" class="input" {{ $allowedKelas ? 'disabled' : '' }}>
                        @if(!$allowedKelas)<option value="">Semua Kelas</option>@endif
                        @foreach($kelasOptions as $k)
                            <option value="{{ $k }}" {{ (string)$kelas === (string)$k ? 'selected' : '' }}>Kelas {{ $k }}</option>
                        @endforeach
                    </select>
                    @if($allowedKelas)<input type="hidden" name="kelas" value="{{ $allowedKelas }}">@endif
                </div>
                <div class="flex-1">
                    <label class="label">Cari (nama / NISN / ortu)</label>
                    <input type="text" name="q" value="{{ $q }}" class="input" placeholder="Cari siswa...">
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-navy">Cari</button>
                    <a href="{{ route('students.index') }}" class="btn btn-outline">Reset</a>
                </div>
            </form>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('students.promote.form', ['from_kelas' => $kelas ?: ($allowedKelas ?: '1')]) }}" class="btn btn-navy">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    Naik Kelas
                </a>
                <a href="{{ route('students.cards', ['kelas' => $kelas ?: ($allowedKelas ?: '1')]) }}" class="btn btn-outline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    Cetak Kartu QR
                </a>
                <a href="{{ route('students.create') }}" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Siswa
                </a>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Daftar Siswa</h2>
                <p class="text-xs text-slate-500 mt-0.5">Total: {{ $students->total() }} siswa</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">No</th>
                        <th class="px-4 py-3 text-left font-semibold">NISN</th>
                        <th class="px-4 py-3 text-left font-semibold">Nama Siswa</th>
                        <th class="px-4 py-3 text-left font-semibold">Kelas</th>
                        <th class="px-4 py-3 text-left font-semibold">L/P</th>
                        <th class="px-4 py-3 text-left font-semibold">Orang Tua</th>
                        <th class="px-4 py-3 text-left font-semibold">No. WhatsApp</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $s)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 text-slate-500">{{ ($students->currentPage()-1)*$students->perPage() + $loop->iteration }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $s->nisn }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $s->nama }}</td>
                            <td class="px-4 py-3">{{ $s->kelas }}</td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $s->jk === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $s->jk }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $s->nama_ortu ?: '-' }}</td>
                            <td class="px-4 py-3">
                                @if($s->no_wa_ortu)
                                    <span class="text-slate-700">{{ $s->no_wa_ortu }}</span>
                                    <div class="text-[11px] text-slate-400">WA: {{ $s->wa_number }}</div>
                                @else
                                    <span class="text-amber-600 text-xs font-medium">Belum diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('students.cards', ['kelas' => $s->kelas, 'ids' => $s->id]) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">QR</a>
                                    <a href="{{ route('students.edit', $s) }}" class="px-2.5 py-1.5 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50 text-xs font-semibold">Edit</a>
                                    <form action="{{ route('students.destroy', $s) }}" method="POST" onsubmit="return confirm('Hapus siswa {{ $s->nama }}? Data absensinya juga akan terhapus.')">
                                        @csrf @method('DELETE')
                                        <button class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">
            {{ $students->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
