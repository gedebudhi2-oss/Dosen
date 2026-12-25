@extends('layouts.app')
@section('content')
@php $title = 'Kartu QR Siswa'; $subtitle = 'Cetak kartu QR untuk absensi'; @endphp

@push('head')
<style>
    /* Desain kartu memakai ukuran metrik tetap agar tampilan layar dan hasil cetak identik. */
    .id-card-sheet { font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
    .print-sheet-header { display: none; }
    .cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, 90mm);
        gap: 14px;
        justify-content: start;
    }
    .id-card {
        box-sizing: border-box;
        width: 90mm;
        height: 56mm;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 3mm;
        overflow: hidden;
        color: #0f1f3a;
        box-shadow: 0 2px 10px rgba(15, 31, 58, .08);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .id-card__head {
        height: 12mm;
        flex: none;
        display: flex;
        align-items: center;
        gap: 2.5mm;
        padding: 0 3mm;
        background: #0f1f3a;
        border-bottom: 1.2mm solid #d4a72c;
        color: #ffffff;
    }
    .id-card__logo {
        width: 8mm;
        height: 8mm;
        flex: none;
        object-fit: contain;
        background: #ffffff;
        border-radius: 1.5mm;
        padding: .6mm;
    }
    .id-card__logo-empty {
        width: 8mm;
        height: 8mm;
        flex: none;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #059669;
        border-radius: 1.5mm;
        font-size: 9pt;
        font-weight: 800;
        color: #ffffff;
    }
    .id-card__brand { min-width: 0; flex: 1; line-height: 1.2; }
    .id-card__app {
        font-size: 8.5pt;
        font-weight: 800;
        letter-spacing: .4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .id-card__school {
        font-size: 6.8pt;
        color: #dbeafe;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .id-card__tag {
        flex: none;
        font-size: 5.5pt;
        font-weight: 700;
        letter-spacing: .3px;
        color: #f0c24b;
        border: 1px solid rgba(240, 194, 75, .65);
        border-radius: 1mm;
        padding: .5mm 1.2mm;
    }
    .id-card__body {
        flex: 1;
        min-height: 0;
        display: flex;
        align-items: center;
        gap: 3mm;
        padding: 2mm 3mm;
    }
    .id-card__qr { width: 25mm; flex: none; text-align: center; }
    .id-card__qr-frame {
        box-sizing: border-box;
        width: 25mm;
        height: 25mm;
        padding: 1mm;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 1.5mm;
    }
    .id-card__qr-inner { width: 23mm; height: 23mm; }
    .id-card__qr-cap {
        margin-top: .8mm;
        font-size: 5.2pt;
        font-weight: 600;
        color: #64748b;
    }
    .id-card__info { flex: 1; min-width: 0; }
    .id-card__name {
        font-size: 10.5pt;
        font-weight: 800;
        line-height: 1.25;
        color: #0f1f3a;
        height: 9mm;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    .id-card__rows {
        margin-top: 1.2mm;
        display: grid;
        grid-template-columns: auto 1fr;
        gap: .7mm 2mm;
        font-size: 7.2pt;
        color: #334155;
    }
    .id-card__rows .k { color: #64748b; font-weight: 600; }
    .id-card__rows .v { font-weight: 700; color: #0f1f3a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .id-card__foot {
        height: 7.5mm;
        flex: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 2mm;
        padding: 0 3mm;
        background: #f8fafc;
        border-top: 1px dashed #cbd5e1;
        font-size: 6pt;
        color: #64748b;
    }
    .id-card__foot strong { color: #047857; font-weight: 700; }
    .id-card__foot span { white-space: nowrap; }

    @media (max-width: 420px) {
        .cards-grid { grid-template-columns: minmax(0, 90mm); justify-content: center; }
        .id-card { max-width: 100%; }
    }

    @media print {
        @page { size: A4 portrait; margin: 10mm; }
        .print-sheet-header {
            display: flex;
            align-items: center;
            gap: 4mm;
            padding-bottom: 3mm;
            margin-bottom: 6mm;
            border-bottom: 1.5px solid #0f1f3a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .print-sheet-header img { width: 12mm; height: 12mm; object-fit: contain; }
        .print-sheet-header h2 { margin: 0; font-size: 13pt; font-weight: 800; color: #0f1f3a; }
        .print-sheet-header p { margin: 1mm 0 0; font-size: 8.5pt; color: #475569; }
        .print-sheet-header .sheet-count { margin-left: auto; font-size: 8pt; font-weight: 700; color: #047857; }
        .cards-grid { grid-template-columns: repeat(2, 90mm); gap: 6mm; justify-content: center; }
        .id-card { box-shadow: none; }
    }
</style>
@endpush

<div class="space-y-6">
    <div class="card p-5 no-print">
        <div class="flex flex-col md:flex-row md:items-end gap-4 justify-between">
            <form method="GET" action="{{ route('students.cards') }}" class="flex items-end gap-3">
                <div>
                    <label class="label">Kelas</label>
                    <select name="kelas" class="input" {{ $allowedKelas ? 'disabled' : '' }}>
                        @foreach($kelasOptions as $k)
                            <option value="{{ $k }}" {{ (string)$kelas === (string)$k ? 'selected' : '' }}>Kelas {{ $k }}</option>
                        @endforeach
                    </select>
                    @if($allowedKelas)<input type="hidden" name="kelas" value="{{ $allowedKelas }}">@endif
                </div>
                <button class="btn btn-navy">Tampilkan</button>
            </form>
            <div class="flex gap-2">
                <button type="button" onclick="cetakKartu()" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak / Simpan PDF
                </button>
                <a href="{{ route('students.index', ['kelas' => $kelas]) }}" class="btn btn-outline">Kembali</a>
            </div>
        </div>
        <p class="text-xs text-slate-500 mt-3">Kartu dicetak 2 kolom per lembar A4 (ukuran 90 × 56 mm), sehingga tampilan cetak sama dengan pratinjau di layar. Aktifkan "Background graphics" bila warna header tidak muncul di printer.</p>
    </div>

    <div class="print-area id-card-sheet">
        <div class="print-sheet-header">
            @if($setting->logo_url)<img src="{{ $setting->logo_url }}" alt="Logo">@endif
            <div>
                <h2>{{ $setting->nama_sekolah }}</h2>
                <p>Kartu Absensi QR Siswa — Kelas {{ $kelas }} · {{ $setting->tahun_ajaran }}</p>
            </div>
            <span class="sheet-count">{{ $students->count() }} kartu</span>
        </div>

        <div class="cards-grid">
            @forelse($students as $s)
                <div class="id-card">
                    <div class="id-card__head">
                        @if($setting->logo_url)
                            <img src="{{ $setting->logo_url }}" alt="Logo" class="id-card__logo">
                        @else
                            <div class="id-card__logo-empty">{{ mb_substr($setting->app_name ?? 'S', 0, 1) }}</div>
                        @endif
                        <div class="id-card__brand">
                            <div class="id-card__app">{{ $setting->app_name }}</div>
                            <div class="id-card__school">{{ $setting->nama_sekolah }}</div>
                        </div>
                        <div class="id-card__tag">KARTU SISWA</div>
                    </div>
                    <div class="id-card__body">
                        <div class="id-card__qr">
                            <div class="id-card__qr-frame">
                                <div id="qr-{{ $s->id }}" class="id-card__qr-inner"></div>
                            </div>
                            <div class="id-card__qr-cap">Scan untuk absen</div>
                        </div>
                        <div class="id-card__info">
                            <div class="id-card__name">{{ $s->nama }}</div>
                            <div class="id-card__rows">
                                <span class="k">NISN</span><span class="v">{{ $s->nisn }}</span>
                                <span class="k">Kelas</span><span class="v">{{ $s->kelas }}</span>
                                <span class="k">L/P</span><span class="v">{{ $s->jk === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="id-card__foot">
                        <span><strong>Kartu Kehadiran Digital</strong> · {{ $setting->tahun_ajaran }}</span>
                        <span>{{ $setting->kode }}</span>
                    </div>
                </div>
            @empty
                <div class="col-span-full card p-8 text-center text-slate-500">Tidak ada siswa untuk kelas ini.</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    function cetakKartu() {
        const slots = document.querySelectorAll('.id-card__qr-inner');
        const siap = slots.length === {{ $students->count() }} &&
            Array.from(slots).every(el => el.querySelector('canvas, img'));
        if (!siap) {
            alert('Kode QR belum selesai dimuat. Periksa koneksi internet, muat ulang halaman, lalu cetak kembali.');
            return;
        }
        window.print();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof QRCode === 'undefined') return;
        @foreach($students as $s)
            new QRCode(document.getElementById('qr-{{ $s->id }}'), {
                text: @json('SICAKRA|' . ($setting->kode ?? '') . '|' . $s->nisn),
                width: 88,
                height: 88,
                colorDark: '#0f1f3a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        @endforeach
    });
</script>
@endpush
@endsection
