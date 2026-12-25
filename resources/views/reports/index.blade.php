@extends('layouts.app')
@section('content')
@php $title = 'Rekap Kehadiran'; $subtitle = 'Rekap bulanan & semester per kelas'; @endphp

<div class="space-y-6">
    <div class="card p-5">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div>
                <label class="label">Mode Rekap</label>
                <select name="mode" class="input" id="modeSelect" onchange="toggleMonth()">
                    <option value="bulanan" {{ $mode==='bulanan'?'selected':'' }}>Bulanan</option>
                    <option value="semester1" {{ $mode==='semester1'?'selected':'' }}>Semester 1 (Jul–Des)</option>
                    <option value="semester2" {{ $mode==='semester2'?'selected':'' }}>Semester 2 (Jan–Jun)</option>
                </select>
            </div>
            <div>
                <label class="label">Kelas</label>
                <select name="kelas" class="input" {{ $allowedKelas ? 'disabled' : '' }}>
                    @foreach($kelasOptions as $k)
                        <option value="{{ $k }}" {{ (string)$kelas===(string)$k?'selected':'' }}>Kelas {{ $k }}</option>
                    @endforeach
                </select>
                @if($allowedKelas)<input type="hidden" name="kelas" value="{{ $allowedKelas }}">@endif
            </div>
            <div id="monthWrap">
                <label class="label">Bulan</label>
                <select name="month" class="input">
                    @for($m=1;$m<=12;$m++)
                        <option value="{{ $m }}" {{ (int)$month===$m?'selected':'' }}>{{ \Carbon\Carbon::create(null,$m,1)->locale('id')->translatedFormat('F') }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="label">Tahun</label>
                <input type="number" name="year" value="{{ $year }}" class="input" min="2020" max="2100">
            </div>
            <div class="flex gap-2">
                <button class="btn btn-navy w-full justify-center">Tampilkan</button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="card p-4"><div class="text-xs text-slate-500 font-medium">Hari Efektif</div><div class="text-2xl font-extrabold text-navy-900 mt-1">{{ $summary['effectiveDays'] }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500 font-medium">Total Hadir</div><div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $summary['H'] }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500 font-medium">Total Sakit</div><div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $summary['S'] }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500 font-medium">Total Izin</div><div class="text-2xl font-extrabold text-blue-600 mt-1">{{ $summary['I'] }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500 font-medium">Total Alpa</div><div class="text-2xl font-extrabold text-rose-600 mt-1">{{ $summary['A'] }}</div></div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-slate-900">Rekap Kelas {{ $kelas }} — {{ $periodLabel }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $setting->nama_sekolah }} &middot; Hari efektif: {{ $summary['effectiveDays'] }} hari</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-outline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Export Excel (CSV)
                </a>
                <a href="{{ route('reports.print', request()->query()) }}" target="_blank" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak / PDF
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">No</th>
                        <th class="px-4 py-3 text-left font-semibold">NISN</th>
                        <th class="px-4 py-3 text-left font-semibold">Nama Siswa</th>
                        <th class="px-4 py-3 text-center font-semibold">L/P</th>
                        <th class="px-4 py-3 text-center font-semibold">H</th>
                        <th class="px-4 py-3 text-center font-semibold">S</th>
                        <th class="px-4 py-3 text-center font-semibold">I</th>
                        <th class="px-4 py-3 text-center font-semibold">A</th>
                        <th class="px-4 py-3 text-center font-semibold">Total</th>
                        <th class="px-4 py-3 text-center font-semibold">% Hadir</th>
                        <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $i => $r)
                        @php
                            $p = $r['predikat'];
                            $pClass = match($p) {
                                'Duta Disiplin' => 'bg-emerald-100 text-emerald-700',
                                'Sahabat Hadir' => 'bg-blue-100 text-blue-700',
                                'Bintang Semangat' => 'bg-amber-100 text-amber-700',
                                default => 'bg-slate-100 text-slate-600'
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 text-slate-500">{{ $i+1 }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $r['student']->nisn }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $r['student']->nama }}</td>
                            <td class="px-4 py-3 text-center">{{ $r['student']->jk }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-emerald-700">{{ $r['H'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-amber-700">{{ $r['S'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-blue-700">{{ $r['I'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-rose-700">{{ $r['A'] }}</td>
                            <td class="px-4 py-3 text-center text-slate-700">{{ $r['total'] }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold {{ $r['percent'] >= 90 ? 'text-emerald-700' : ($r['percent'] >= 75 ? 'text-amber-700' : 'text-rose-700') }}">{{ $r['percent'] }}%</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($p)
                                    <span class="badge {{ $pClass }}">{{ $p }}</span>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-5 py-10 text-center text-slate-500">Tidak ada data siswa untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleMonth() {
    const mode = document.getElementById('modeSelect').value;
    document.getElementById('monthWrap').style.display = (mode === 'bulanan') ? '' : 'none';
}
toggleMonth();
</script>
@endpush
@endsection
