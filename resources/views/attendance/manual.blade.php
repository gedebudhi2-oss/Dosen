@extends('layouts.app')
@section('content')
@php $title = 'Absensi Manual'; $subtitle = 'Kelola kehadiran per kelas'; @endphp

<div class="space-y-6">
    <div class="card p-5">
        <form method="GET" action="{{ route('attendance.manual') }}" class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-1">
                <label class="label">Kelas</label>
                <select name="kelas" class="input" {{ $allowedKelas ? 'disabled' : '' }}>
                    @foreach($kelasOptions as $k)
                        <option value="{{ $k }}" {{ (string)$kelas === (string)$k ? 'selected' : '' }}>Kelas {{ $k }}</option>
                    @endforeach
                </select>
                @if($allowedKelas)
                    <input type="hidden" name="kelas" value="{{ $allowedKelas }}">
                    <p class="text-xs text-slate-500 mt-1">Guru hanya dapat mengakses kelas ampuannya.</p>
                @endif
            </div>
            <div class="flex-1">
                <label class="label">Tanggal</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" class="input">
            </div>
            <div class="flex gap-2">
                <button class="btn btn-navy">Tampilkan</button>
                <a href="{{ route('attendance.manual') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('attendance.manual.store') }}" class="card overflow-hidden">
        @csrf
        <input type="hidden" name="kelas" value="{{ $kelas }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/60">
            <div>
                <h2 class="font-bold text-slate-900">Daftar Siswa Kelas {{ $kelas }}</h2>
                <p class="text-sm text-slate-500">Tanggal: {{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y') }} &middot; {{ $students->count() }} siswa</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="markAll('H')" class="btn btn-primary !py-2">Tandai Semua Hadir</button>
                <button type="submit" class="btn btn-navy !py-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Absensi
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-white text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold w-12">No</th>
                        <th class="px-4 py-3 text-left font-semibold">Siswa</th>
                        <th class="px-4 py-3 text-center font-semibold">Status</th>
                        <th class="px-4 py-3 text-left font-semibold">Jam Datang</th>
                        <th class="px-4 py-3 text-left font-semibold">Jam Pulang</th>
                        <th class="px-4 py-3 text-left font-semibold">Catatan</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $i => $s)
                        @php $a = $attendances->get($s->id); $status = $a->status ?? 'H'; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 text-slate-500">{{ $i+1 }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $s->nama }}</div>
                                <div class="text-xs text-slate-500">NISN: {{ $s->nisn }} &middot; {{ $s->jk === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    @foreach(['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'] as $val => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="status[{{ $s->id }}]" value="{{ $val }}" class="peer sr-only status-radio" {{ $status === $val ? 'checked' : '' }}>
                                            <span class="inline-flex items-center justify-center min-w-[42px] px-2 py-1.5 rounded-lg border text-xs font-bold
                                                peer-checked:shadow-sm
                                                {{ $val==='H' ? 'border-emerald-200 text-emerald-700 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600' : '' }}
                                                {{ $val==='S' ? 'border-amber-200 text-amber-700 peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500' : '' }}
                                                {{ $val==='I' ? 'border-blue-200 text-blue-700 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600' : '' }}
                                                {{ $val==='A' ? 'border-rose-200 text-rose-700 peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-600' : '' }}
                                                bg-white hover:bg-slate-50">{{ $val }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <input type="time" name="jam_datang[{{ $s->id }}]" value="{{ $a && $a->jam_datang ? substr($a->jam_datang,0,5) : '' }}" class="input !py-2 !px-2 w-32 tabular-nums">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <input type="time" name="jam_pulang[{{ $s->id }}]" value="{{ $a && $a->jam_pulang ? substr($a->jam_pulang,0,5) : '' }}" class="input !py-2 !px-2 w-32 tabular-nums">
                                    @if($a && !$a->jam_pulang)
                                        <button type="submit" form="plg-{{ $a->id }}" class="px-2.5 py-2 rounded-lg bg-navy-800 text-white text-xs font-semibold hover:bg-navy-700" title="Catat jam pulang sekarang">Plg</button>
                                    @elseif($a && $a->jam_pulang)
                                        <span class="text-[11px] text-emerald-700 font-medium">Tercatat</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="catatan[{{ $s->id }}]" value="{{ $a->catatan ?? '' }}" class="input !py-2 min-w-[180px]" placeholder="Catatan (opsional)">
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($a && $s->wa_number)
                                    <a href="{{ route('attendance.wa', $a) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-green-50 text-green-700 hover:bg-green-100 text-xs font-semibold border border-green-200">WA</a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada siswa di kelas ini. <a href="{{ route('students.create') }}" class="text-emerald-700 font-semibold underline">Tambah siswa</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->count() > 0)
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-4">
            <p class="text-xs text-slate-500">Perubahan disimpan per kelas & tanggal yang dipilih.</p>
            <button type="submit" class="btn btn-navy">Simpan Absensi</button>
        </div>
        @endif
    </form>

    {{-- hidden forms for "Plg" buttons (outside main form to avoid nesting) --}}
    @foreach($students as $s)
        @php $a = $attendances->get($s->id); @endphp
        @if($a && !$a->jam_pulang)
            <form id="plg-{{ $a->id }}" method="POST" action="{{ route('attendance.pulang', $a) }}" class="hidden">@csrf</form>
        @endif
    @endforeach
</div>

@push('scripts')
<script>
function markAll(val) {
    document.querySelectorAll('.status-radio[value="'+val+'"]').forEach(r => { r.checked = true; });
}
</script>
@endpush
@endsection
