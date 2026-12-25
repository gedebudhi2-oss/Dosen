<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Rekap Kehadiran - {{ $setting->nama_sekolah }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #111827; margin: 0; padding: 24px; font-size: 12px; }
        .kop { display:flex; align-items:center; gap:16px; border-bottom: 3px double #0f1f3a; padding-bottom: 12px; margin-bottom: 18px; }
        .logo { width:64px; height:64px; border:2px solid #0f1f3a; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:800; color:#0f1f3a; font-size:10px; text-align:center; line-height:1.1; }
        .kop-text { flex:1; text-align:center; }
        .kop-text .instansi { font-size:12px; font-weight:600; letter-spacing:.5px; text-transform:uppercase; }
        .kop-text .sekolah { font-size:20px; font-weight:800; color:#0f1f3a; margin:2px 0; text-transform:uppercase; }
        .kop-text .alamat { font-size:11px; color:#374151; }
        .kop-text .meta { font-size:10px; color:#4b5563; margin-top:2px; }
        h1 { text-align:center; font-size:15px; margin: 0 0 4px; text-transform:uppercase; letter-spacing:.5px; }
        .subtitle { text-align:center; font-size:12px; margin-bottom:16px; color:#374151; }
        .info { margin-bottom: 12px; display:flex; gap:24px; flex-wrap:wrap; }
        .info div { min-width: 180px; }
        .info span { display:inline-block; width:100px; color:#374151; }
        table { width:100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border:1px solid #6b7280; padding:6px 6px; }
        th { background:#eef6f2; font-weight:700; text-align:center; color:#0f1f3a; }
        td.center { text-align:center; }
        .footer { margin-top: 28px; display:flex; justify-content:space-between; gap:24px; }
        .sign { width: 260px; text-align:center; }
        .sign .space { height:72px; }
        .sign .name { font-weight:700; text-decoration:underline; }
        .sign .nip { font-size:11px; color:#374151; }
        .note { margin-top: 14px; font-size:10px; color:#6b7280; }
        .toolbar { margin-bottom: 16px; display:flex; gap:8px; }
        .btn { padding:8px 14px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; cursor:pointer; font-weight:600; font-family:inherit; }
        .btn-primary { background:#059669; color:#fff; border-color:#059669; }
        @media print { .no-print { display:none !important; } body { padding: 0; } @page { size: A4 portrait; margin: 12mm; } }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn" onclick="window.close()">Tutup</button>
    </div>

    <div class="kop">
        @if($setting->logo_url)
            <img src="{{ $setting->logo_url }}" alt="Logo sekolah" class="logo" style="object-fit:contain;border:none;border-radius:8px;padding:2px;background:#fff;box-shadow:0 2px 8px rgba(15,31,58,.08);">
        @else
            <div class="logo" style="background:linear-gradient(135deg,#34d399,#059669);border:none;color:#fff;box-shadow:0 4px 10px rgba(5,150,105,.2);">
                <svg width="30" height="30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
        @endif
        <div class="kop-text">
            <div class="instansi">{{ $setting->pemerintah_daerah ?: 'Pemerintah Daerah' }}</div>
            <div class="sekolah">{{ $setting->nama_sekolah }}</div>
            <div class="alamat">{{ $setting->alamat ?: '-' }}</div>
            <div class="meta">NPSN: {{ $setting->npsn ?: '-' }} &nbsp;|&nbsp; Tahun Ajaran: {{ $setting->tahun_ajaran ?: '-' }} &nbsp;|&nbsp; {{ $setting->semester ?: '' }}</div>
        </div>
        <div style="width:64px;flex-shrink:0;"></div>
    </div>

    <h1>Rekapitulasi Kehadiran Siswa</h1>
    <div class="subtitle">Periode: {{ $periodLabel }}</div>

    <div class="info">
        <div><span>Kelas</span>: <strong>{{ $kelas }}</strong></div>
        <div><span>Hari Efektif</span>: <strong>{{ $summary['effectiveDays'] }} hari</strong></div>
        <div><span>Jumlah Siswa</span>: <strong>{{ $rows->count() }} siswa</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:90px;">NISN</th>
                <th>Nama Siswa</th>
                <th style="width:32px;">L/P</th>
                <th style="width:34px;">H</th>
                <th style="width:34px;">S</th>
                <th style="width:34px;">I</th>
                <th style="width:34px;">A</th>
                <th style="width:42px;">Total</th>
                <th style="width:55px;">% Hadir</th>
                <th style="width:110px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $r)
            <tr>
                <td class="center">{{ $i+1 }}</td>
                <td class="center">{{ $r['student']->nisn }}</td>
                <td>{{ $r['student']->nama }}</td>
                <td class="center">{{ $r['student']->jk }}</td>
                <td class="center">{{ $r['H'] }}</td>
                <td class="center">{{ $r['S'] }}</td>
                <td class="center">{{ $r['I'] }}</td>
                <td class="center">{{ $r['A'] }}</td>
                <td class="center">{{ $r['total'] }}</td>
                <td class="center">{{ $r['percent'] }}%</td>
                <td class="center">{{ $r['predikat'] ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="11" class="center" style="padding:18px;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">Keterangan: H = Hadir, S = Sakit, I = Izin, A = Alpa. Persentase kehadiran dihitung dari hadir / hari efektif.</div>

    <div class="footer">
        <div class="sign">
            <div>Mengetahui,</div>
            <div>Kepala Sekolah</div>
            <div class="space"></div>
            <div class="name">{{ $setting->kepala_sekolah ?: '........................................' }}</div>
            <div class="nip">NIP. {{ $setting->nip_kepsek ?: '........................................' }}</div>
        </div>
        <div class="sign">
            <div>{{ $setting->kota ?: 'Kota' }}, {{ \Carbon\Carbon::now($setting->timezone ?? config('app.timezone'))->locale('id')->translatedFormat('d F Y') }}</div>
            <div>Guru Kelas {{ $kelas }}</div>
            <div class="space"></div>
            <div class="name">{{ $waliKelas }}</div>
            <div class="nip">NIP. ........................................</div>
        </div>
    </div>
</body>
</html>

