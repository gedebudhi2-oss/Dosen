@extends('layouts.app')

@section('content')
@php
    $title = 'Dashboard';
    $subtitle = 'Ringkasan kehadiran hari ini';
@endphp

<div class="space-y-6">
    <!-- Hero / date -->
    <div class="bg-gradient-to-r from-navy-900 via-navy-800 to-emerald-800 rounded-2xl p-6 sm:p-8 text-white shadow-sm relative overflow-hidden">
        <div class="absolute right-0 top-0 w-64 h-64 bg-emerald-400/10 rounded-full -translate-y-1/2 translate-x-1/3"></div>
        <div class="absolute right-20 bottom-0 w-32 h-32 bg-amber-300/10 rounded-full translate-y-1/2"></div>
        <div class="relative flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-emerald-300 font-semibold text-sm mb-1">Selamat datang, {{ auth()->user()->nama }}</p>
                <div class="flex items-center gap-3">
                    @if($setting->logo_url)
                        <img src="{{ $setting->logo_url }}" alt="Logo sekolah" class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-contain bg-white/95 p-1.5 shadow-sm flex-shrink-0">
                    @endif
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $setting->app_name }} — {{ $setting->nama_sekolah }}</h2>
                </div>
                <p class="text-slate-200 mt-2 text-sm">
                    {{ \Carbon\Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y') }}
                    <span class="mx-2 text-slate-400">•</span>
                    <span id="clockDash" class="font-semibold tabular-nums">--:--:-- {{ $setting->zona_waktu }}</span>
                </p>
                @php $kelasList = auth()->user()->kelasAmpuanList(); @endphp
                @if(auth()->user()->isGuru() && !empty($kelasList) && !in_array('ALL', $kelasList, true))
                    <span class="inline-flex mt-3 items-center px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-emerald-200">
                        Akses Kelas: {{ implode(', ', $kelasList) }}
                    </span>
                @endif
            </div>
            <div class="flex gap-3">
                <a href="{{ route('attendance.scan') }}" class="btn bg-emerald-500 hover:bg-emerald-400 text-white shadow-lg shadow-emerald-900/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    Scan QR
                </a>
                <a href="{{ route('attendance.manual') }}" class="btn bg-white/10 hover:bg-white/20 text-white border border-white/20">
                    Absensi Manual
                </a>
            </div>
        </div>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="card p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Total Siswa</p>
                    <p class="mt-2 text-3xl font-extrabold text-navy-900">{{ $totalSiswa }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $allowedKelas ? 'Kelas '.$allowedKelas : 'Seluruh kelas' }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-navy-900/5 text-navy-900 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Hadir Hari Ini</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $hadir }}</p>
                    <p class="mt-1 text-xs text-emerald-700 font-medium">{{ $persenHadir }}% dari total siswa</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-3 h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min($persenHadir,100) }}%"></div>
            </div>
        </div>
        <div class="card p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Izin / Sakit</p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-600">{{ $izinSakit }}</p>
                    <p class="mt-1 text-xs text-slate-500">Perlu perhatian wali kelas</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Belum Absen / Alpa</p>
                    <p class="mt-2 text-3xl font-extrabold text-rose-600">{{ $belumAbsen }}</p>
                    <p class="mt-1 text-xs text-slate-500">Alpa tercatat: {{ $alpa }} siswa</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent activity -->
    <div class="card">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900">Aktivitas Absensi Hari Ini</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pencatatan terbaru (datang/pulang/manual)</p>
            </div>
            <a href="{{ route('attendance.manual') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Lihat absensi manual &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold">Siswa</th>
                        <th class="text-left px-5 py-3 font-semibold">Kelas</th>
                        <th class="text-left px-5 py-3 font-semibold">Status</th>
                        <th class="text-left px-5 py-3 font-semibold">Jam Datang</th>
                        <th class="text-left px-5 py-3 font-semibold">Jam Pulang</th>
                        <th class="text-left px-5 py-3 font-semibold">Pencatat</th>
                        <th class="text-right px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recent as $row)
                        @php
                            $badge = match($row->status) {
                                'H' => 'bg-emerald-100 text-emerald-700',
                                'S' => 'bg-amber-100 text-amber-700',
                                'I' => 'bg-blue-100 text-blue-700',
                                'A' => 'bg-rose-100 text-rose-700',
                                default => 'bg-slate-100 text-slate-700'
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-800">{{ $row->student->nama ?? '-' }}</div>
                                <div class="text-xs text-slate-500">NISN: {{ $row->student->nisn ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $row->student->kelas ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="badge {{ $badge }}">{{ $row->statusLabel() }}</span>
                            </td>
                            <td class="px-5 py-3 tabular-nums text-slate-700">{{ $row->jam_datang ? substr($row->jam_datang,0,5) : '-' }}</td>
                            <td class="px-5 py-3 tabular-nums text-slate-700">{{ $row->jam_pulang ? substr($row->jam_pulang,0,5) : '-' }}</td>
                            <td class="px-5 py-3 text-slate-500 text-xs">{{ $row->recorder->nama ?? '-' }}</td>
                            <td class="px-5 py-3 text-right">
                                @if($row->student && $row->student->wa_number)
                                    <a href="{{ route('attendance.wa', $row) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-green-50 text-green-700 hover:bg-green-100 text-xs font-semibold border border-green-200">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884Z"/></svg>
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">No. WA kosong</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                <div class="font-medium">Belum ada aktivitas absensi hari ini.</div>
                                <div class="text-xs mt-1">Mulai dengan scan QR atau absensi manual.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function updateClockDash() {
        const el = document.getElementById('clockDash');
        if (!el) return;
        const now = new Date();
        el.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute:'2-digit', second:'2-digit', timeZone: @json($setting->timezone) }) + ' {{ $setting->zona_waktu }}';
    }
    updateClockDash(); setInterval(updateClockDash, 1000);
</script>
@endpush
@endsection
