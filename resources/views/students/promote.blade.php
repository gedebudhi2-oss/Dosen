@extends('layouts.app')
@section('content')
@php $title = 'Naik Kelas'; $subtitle = 'Pindahkan siswa ke kelas berikutnya tanpa mengulang input data'; @endphp

<div class="space-y-6" x-data="{
        selected: [],
        allIds: @js($students->pluck('id')->values()),
        toggleAll(e) { this.selected = e.target.checked ? [...this.allIds] : []; },
        get allChecked() { return this.allIds.length > 0 && this.selected.length === this.allIds.length; }
    }">
    <div class="card p-5">
        <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
            <form method="GET" action="{{ route('students.promote.form') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
                <div class="w-full sm:w-56">
                    <label class="label">Dari Kelas</label>
                    <select name="from_kelas" class="input" {{ $allowedKelas ? 'disabled' : '' }} onchange="this.form.submit()">
                        @foreach($kelasOptions as $k)
                            <option value="{{ $k }}" {{ (string)$fromKelas === (string)$k ? 'selected' : '' }}>Kelas {{ $k }}</option>
                        @endforeach
                    </select>
                    @if($allowedKelas)<input type="hidden" name="from_kelas" value="{{ $allowedKelas }}">@endif
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-outline" type="submit">Tampilkan</button>
                    <a href="{{ route('students.index', ['kelas' => $fromKelas]) }}" class="btn btn-outline">Kembali ke Data Siswa</a>
                </div>
            </form>
            <div class="text-sm text-slate-500 max-w-xl">
                <span class="font-semibold text-slate-700">Catatan:</span> memindahkan siswa hanya mengubah kelas pada data siswa yang sama, sehingga <span class="font-semibold text-emerald-700">riwayat absensi tetap tersambung</span>.
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('students.promote') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="from_kelas" value="{{ $fromKelas }}">

        <div class="card p-5">
            <div class="flex flex-col md:flex-row md:items-end gap-4 justify-between">
                <div class="max-w-md w-full">
                    <label class="label">Naikkan ke</label>
                    <input type="text" name="to_kelas" list="to_kelas_list" class="input" required
                        value="{{ old('to_kelas') }}" placeholder="Ketik / pilih kelas tujuan (contoh: 5A)" autocomplete="off">
                    <datalist id="to_kelas_list">
                        @foreach($targetOptions as $k)
                            <option value="{{ $k }}">{{ $k === 'LULUS' ? 'LULUS (arsip kelulusan)' : ($k === 'ALUMNI' ? 'ALUMNI (arsip)' : 'Kelas ' . $k) }}</option>
                        @endforeach
                    </datalist>
                    <p class="text-xs text-slate-500 mt-1">Bisa pilih dari daftar atau ketik nama kelas baru (mis. 5A, 6B). Pilih "LULUS/ALUMNI" jika siswa sudah tamat.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-sm text-slate-600">
                        <span class="font-semibold" x-text="selected.length"></span> siswa dipilih
                    </div>
                    <button type="submit" class="btn btn-primary"
                        onclick="return confirm('Naikkan siswa yang dipilih ke kelas tujuan? Riwayat absensi akan tetap tersimpan.');">
                        Naikkan Siswa Terpilih
                    </button>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-bold text-slate-900">Daftar Siswa Kelas {{ $fromKelas }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Total: {{ $students->count() }} siswa. Centang siswa yang akan dinaikkan.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 select-none">
                    <input type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        @change="toggleAll($event)" :checked="allChecked">
                    <span>Pilih semua</span>
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold w-12">Pilih</th>
                            <th class="px-4 py-3 text-left font-semibold">No</th>
                            <th class="px-4 py-3 text-left font-semibold">NISN</th>
                            <th class="px-4 py-3 text-left font-semibold">Nama Siswa</th>
                            <th class="px-4 py-3 text-left font-semibold">Kelas Saat Ini</th>
                            <th class="px-4 py-3 text-left font-semibold">L/P</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $s)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3">
                                    <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" x-model.number="selected"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ $s->nisn }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $s->nama }}</td>
                                <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ $s->kelas }}</span></td>
                                <td class="px-4 py-3">
                                    <span class="badge {{ $s->jk === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $s->jk }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <div class="card p-4 bg-amber-50 border-amber-200">
        <div class="flex items-start gap-3">
            <svg class="w-5 h-5 mt-0.5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>
            <div class="text-sm text-amber-900">
                <div class="font-semibold">Tips kenaikan kelas</div>
                <ul class="list-disc pl-5 mt-1 space-y-0.5">
                    <li>Lakukan kenaikan kelas per rombel (mis. Kelas 1 → Kelas 2) setelah tahun ajaran berganti.</li>
                    <li>Jangan membuat data siswa baru untuk anak yang sama; cukup naikkan kelasnya agar riwayat absensi tidak terpisah.</li>
                    <li>Jika ada siswa tinggal kelas, jangan centang siswa tersebut.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
