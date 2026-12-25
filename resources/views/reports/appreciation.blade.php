@extends('layouts.app')
@section('content')
@php $title = 'Apresiasi Kehadiran'; $subtitle = 'Penghargaan positif untuk siswa rajin hadir'; @endphp

<div class="space-y-6">
    <div class="card p-5">
        <form method="GET" action="{{ route('reports.appreciation') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div>
                <label class="label">Periode</label>
                <select name="mode" class="input" id="modeSelect2" onchange="toggleMonth2()">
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
            <div id="monthWrap2">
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
            <div>
                <button class="btn btn-navy w-full justify-center">Tampilkan</button>
            </div>
        </form>
    </div>

    <div class="bg-gradient-to-r from-amber-50 to-emerald-50 border border-amber-200 rounded-2xl p-5">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
            </div>
            <div>
                <h2 class="font-extrabold text-slate-900 text-lg">Apresiasi Kehadiran Positif (Non-Kompetitif)</h2>
                <p class="text-sm text-slate-600 mt-1">Semua siswa yang memenuhi ambang kehadiran berhak mendapat apresiasi. Ini bentuk dorongan positif, bukan peringkat.</p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs">
                    <span class="badge bg-emerald-100 text-emerald-800 px-3 py-1">Duta Disiplin: &ge; 98%</span>
                    <span class="badge bg-blue-100 text-blue-800 px-3 py-1">Sahabat Hadir: 95% – 97,9%</span>
                    <span class="badge bg-amber-100 text-amber-800 px-3 py-1">Bintang Semangat: 90% – 94,9%</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900">Penerima Apresiasi — Kelas {{ $kelas }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Periode: {{ $periodLabel }} &middot; Hari efektif: {{ $effectiveDays }} hari</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">No</th>
                        <th class="px-4 py-3 text-left font-semibold">NISN</th>
                        <th class="px-4 py-3 text-left font-semibold">Nama Siswa</th>
                        <th class="px-4 py-3 text-center font-semibold">Hadir</th>
                        <th class="px-4 py-3 text-center font-semibold">% Hadir</th>
                        <th class="px-4 py-3 text-left font-semibold">Predikat</th>
                        <th class="px-4 py-3 text-right font-semibold">Sertifikat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $i => $r)
                        @php
                            $pClass = match($r['predikat']) {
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
                            <td class="px-4 py-3 text-center font-semibold text-emerald-700">{{ $r['H'] }}</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $r['percent'] }}%</td>
                            <td class="px-4 py-3"><span class="badge {{ $pClass }}">{{ $r['predikat'] }}</span></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('reports.certificate', ['student' => $r['student']->id, 'mode'=>$mode,'month'=>$month,'year'=>$year]) }}" target="_blank" class="btn btn-gold !py-2 !px-3 text-xs">
                                    Cetak Sertifikat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            <div class="font-medium">Belum ada siswa yang memenuhi ambang apresiasi pada periode ini.</div>
                            <div class="text-xs mt-1">Pastikan data kehadiran sudah diisi dan periode yang dipilih sesuai.</div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleMonth2() {
    const mode = document.getElementById('modeSelect2').value;
    document.getElementById('monthWrap2').style.display = (mode === 'bulanan') ? '' : 'none';
}
toggleMonth2();
</script>
@endpush
@endsection
