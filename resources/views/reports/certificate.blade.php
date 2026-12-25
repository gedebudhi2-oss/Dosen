<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Apresiasi - {{ $student->nama }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin:0; padding:24px; background:#eef2f7; font-family:'Plus Jakarta Sans', Arial, sans-serif; color:#1f2937; }
        .toolbar { margin: 0 auto 16px; max-width: 1000px; display:flex; gap:8px; }
        .btn { padding:10px 16px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; cursor:pointer; font-weight:700; font-family:inherit; }
        .btn-primary { background:#059669; color:#fff; border-color:#059669; }
        .sheet-wrap { max-width: 1000px; margin: 0 auto; }
        .certificate {
            background: #fffdf7;
            position: relative;
            padding: 28px;
            border: 10px solid #162a4a;
            min-height: 680px;
            box-shadow: 0 10px 30px rgba(15,31,58,.12);
            overflow: hidden;
        }
        .certificate:before {
            content:""; position:absolute; inset:10px; border:2px solid #d4a72c; pointer-events:none;
        }
        .certificate:after {
            content:""; position:absolute; inset:18px; border:1px solid rgba(22,42,74,.25); pointer-events:none;
        }
        .ornament {
            position:absolute; width:220px; height:220px; border-radius:50%;
            background: radial-gradient(circle at 30% 30%, rgba(16,185,129,.18), rgba(16,185,129,0) 65%);
            filter: blur(2px);
        }
        .ornament.tl { top:-60px; left:-60px; }
        .ornament.br { bottom:-70px; right:-70px; background: radial-gradient(circle at 30% 30%, rgba(212,167,44,.22), rgba(212,167,44,0) 65%); }
        .watermark {
            position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
            font-size:120px; font-weight:800; color:rgba(15,31,58,.03); transform:rotate(-18deg);
            letter-spacing:8px; pointer-events:none;
        }
        .content { position:relative; z-index:2; text-align:center; padding: 20px 28px; }
        .brand { display:flex; align-items:center; justify-content:center; gap:12px; margin-bottom: 8px; }
        .brand-badge { width:56px; height:56px; border-radius:14px; background:linear-gradient(135deg,#059669,#10b981); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:14px; box-shadow:0 8px 18px rgba(5,150,105,.25); }
        .brand-name { text-align:left; }
        .brand-name .app { font-weight:800; color:#162a4a; letter-spacing:.5px; font-size:14px; }
        .brand-name .school { font-size:12px; color:#475569; }
        .eyebrow { margin-top: 22px; font-size:13px; letter-spacing:4px; text-transform:uppercase; color:#047857; font-weight:700; }
        .title { font-family:'Playfair Display', Georgia, serif; font-size:52px; line-height:1.05; color:#162a4a; margin:10px 0 6px; font-weight:800; }
        .subtitle { font-size:14px; color:#475569; margin-bottom: 22px; }
        .given { font-size:13px; color:#475569; margin-bottom: 6px; }
        .student-name { font-family:'Playfair Display', Georgia, serif; font-size:38px; color:#0f1f3a; font-weight:700; margin: 0 0 10px; }
        .line { height:1px; background:linear-gradient(90deg, transparent, #d4a72c, transparent); margin: 0 auto 16px; max-width: 520px; }
        .meta { display:flex; justify-content:center; gap:18px; flex-wrap:wrap; margin-bottom: 18px; font-size:13px; color:#334155; }
        .meta span b { color:#0f1f3a; }
        .award-box { margin: 18px auto; max-width: 640px; background:linear-gradient(180deg,#fffaf0,#fff); border:1px solid #ecdca8; border-radius:16px; padding:16px 20px; }
        .award-label { font-size:12px; color:#92400e; font-weight:700; letter-spacing:2px; text-transform:uppercase; margin-bottom:6px; }
        .award-name { font-size:30px; font-weight:800; color:#b88f1f; margin:0; }
        .award-desc { margin-top:8px; font-size:12px; color:#475569; line-height:1.6; }
        .stats { margin-top: 14px; display:flex; justify-content:center; gap:24px; font-size:13px; color:#334155; }
        .stats .pill { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:6px 12px; border-radius:999px; font-weight:700; }
        .footer { margin-top: 36px; display:flex; justify-content:space-between; align-items:flex-end; gap:24px; padding: 0 10px; }
        .sign { width: 280px; text-align:center; }
        .sign .role { font-size:12px; color:#475569; }
        .sign .space { height:72px; }
        .sign .name { font-weight:800; color:#0f1f3a; text-decoration:underline; }
        .sign .nip { font-size:11px; color:#475569; margin-top:2px; }
        .seal { width:110px; height:110px; border-radius:50%; border:3px solid rgba(212,167,44,.6); display:flex; align-items:center; justify-content:center; color:#b88f1f; font-weight:800; font-size:11px; text-align:center; transform:rotate(-8deg); background:rgba(255,251,235,.7); }
        .footer-note { margin-top:18px; font-size:10px; color:#64748b; text-align:center; }
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            html, body {
                width: 100%;
                margin: 0;
                padding: 0;
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display:none !important; }
            .sheet-wrap { max-width:none; width:100%; margin:0; }
            /* Tinggi mengikuti konten (auto) agar tanda tangan & catatan kaki tidak terpotong;
               ukuran area cetak A4 landscape = 281 x 194 mm. */
            .certificate {
                width: 100%;
                height: auto;
                min-height: 186mm;
                padding: 6mm;
                border-width: 2.5mm;
                box-shadow: none;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .certificate:before { inset: 3mm; border-width: 0.5mm; }
            .certificate:after { inset: 5mm; border-width: 0.3mm; }
            .content { padding: 3mm 6mm; }
            .brand { margin-bottom: 2mm; }
            .brand-badge, .brand img { width: 12mm; height: 12mm; border-radius: 3mm; }
            .brand-name .app { font-size: 10pt; }
            .brand-name .school { font-size: 8.5pt; }
            .eyebrow { margin-top: 4mm; font-size: 9pt; letter-spacing: 2.5pt; }
            .title { font-size: 30pt; margin: 2mm 0 1mm; }
            .subtitle { font-size: 9pt; margin-bottom: 5mm; }
            .given { font-size: 9pt; margin-bottom: 1mm; }
            .student-name { font-size: 22pt; margin: 0 0 2mm; }
            .line { margin-bottom: 3mm; max-width: 140mm; }
            .meta { gap: 5mm; margin-bottom: 4mm; font-size: 9pt; }
            .award-box { margin: 3mm auto; max-width: 175mm; padding: 3mm 5mm; border-radius: 3mm; }
            .award-label { font-size: 8pt; margin-bottom: 1mm; }
            .award-name { font-size: 18pt; }
            .award-desc { margin-top: 2mm; font-size: 8.5pt; line-height: 1.4; }
            .stats { margin-top: 3mm; gap: 5mm; font-size: 8.5pt; }
            .stats .pill { padding: 1mm 3mm; }
            .footer { margin-top: 7mm; padding: 0 4mm; }
            .sign { width: 70mm; }
            .sign .role { font-size: 8.5pt; }
            .sign .space { height: 16mm; }
            .sign .name { font-size: 9.5pt; }
            .sign .nip { font-size: 8pt; }
            .seal { width: 28mm; height: 28mm; font-size: 8pt; border-width: 0.7mm; }
            .footer-note { margin-top: 3mm; font-size: 7.5pt; }
            .watermark { font-size: 80px; }
        }
        /* Fallback bila dialog cetak tetap memakai A4 portrait (mis. @page diabaikan browser):
           perkecil komposisi agar sertifikat tetap utuh, tidak terpotong di sisi kanan. */
        @media print and (max-width: 800px) {
            .certificate { min-height: 0; padding: 4mm; border-width: 2mm; }
            .certificate:before { inset: 2mm; }
            .certificate:after { inset: 3.5mm; }
            .content { padding: 2mm 3mm; }
            .title { font-size: 24pt; }
            .student-name { font-size: 18pt; }
            .award-name { font-size: 15pt; }
            .subtitle, .award-desc { font-size: 8pt; }
            .footer { margin-top: 5mm; }
            .sign { width: 50mm; }
            .sign .space { height: 12mm; }
            .seal { width: 22mm; height: 22mm; }
            .stats { gap: 3mm; flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn" onclick="window.close()">Tutup</button>
    </div>

    <div class="sheet-wrap">
        <div class="certificate">
            <div class="ornament tl"></div>
            <div class="ornament br"></div>
            <div class="watermark">{{ $setting->app_name }}</div>

            <div class="content">
                <div class="brand">
                    @if($setting->logo_url)
                        <img src="{{ $setting->logo_url }}" alt="Logo sekolah" style="width:56px;height:56px;border-radius:14px;object-fit:contain;background:#fff;border:1px solid #e5e7eb;padding:4px;box-shadow:0 4px 12px rgba(15,31,58,.08);">
                    @else
                        <div class="brand-badge">
                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                    @endif
                    <div class="brand-name">
                        <div class="app">{{ $setting->app_name }}</div>
                        <div class="school">{{ $setting->nama_sekolah }}</div>
                    </div>
                </div>

                <div class="eyebrow">Sertifikat Apresiasi</div>
                <div class="title">Penghargaan Kehadiran</div>
                <div class="subtitle">Diberikan sebagai bentuk apresiasi positif atas kedisiplinan dan semangat hadir di sekolah.</div>

                <div class="given">Diberikan kepada:</div>
                <div class="student-name">{{ $student->nama }}</div>
                <div class="line"></div>

                <div class="meta">
                    <span>NISN: <b>{{ $student->nisn }}</b></span>
                    <span>Kelas: <b>{{ $student->kelas }}</b></span>
                    <span>Periode: <b>{{ $periodLabel }}</b></span>
                </div>

                <div class="award-box">
                    <div class="award-label">Predikat Apresiasi</div>
                    <p class="award-name">{{ $predikat }}</p>
                    <div class="award-desc">
                        Terima kasih telah menunjukkan sikap disiplin dan komitmen hadir di sekolah.
                        Pencapaian ini diharapkan menjadi teladan dan motivasi positif bagi diri sendiri maupun teman-teman.
                    </div>
                    <div class="stats">
                        <span class="pill">Persentase Hadir: {{ $percent }}%</span>
                        <span class="pill" style="background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8;">Hadir: {{ $H }} hari</span>
                        <span class="pill" style="background:#fffbeb;border-color:#fde68a;color:#92400e;">Hari Efektif: {{ $effectiveDays }} hari</span>
                    </div>
                </div>

                <div class="footer">
                    <div class="sign">
                        <div class="role">Mengetahui,</div>
                        <div class="role">Kepala Sekolah</div>
                        <div class="space"></div>
                        <div class="name">{{ $setting->kepala_sekolah ?: '........................................' }}</div>
                        <div class="nip">NIP. {{ $setting->nip_kepsek ?: '........................................' }}</div>
                    </div>

                    <div class="seal">SEKOLAH<br>PENGGERAK<br>DISIPLIN</div>

                    <div class="sign">
                        <div class="role">{{ $setting->kota ?: 'Kota' }}, {{ \Carbon\Carbon::now($setting->timezone ?? config('app.timezone'))->locale('id')->translatedFormat('d F Y') }}</div>
                        <div class="role">Wali Kelas {{ $student->kelas }}</div>
                        <div class="space"></div>
                        <div class="name">{{ auth()->user()->nama ?? '........................................' }}</div>
                        <div class="nip">NIP. {{ auth()->user()->nip ?? '........................................' }}</div>
                    </div>
                </div>

                <div class="footer-note">{{ $setting->nama_sekolah }} &bull; {{ $setting->alamat }} &bull; Tahun Ajaran {{ $setting->tahun_ajaran }}</div>
            </div>
        </div>
    </div>
</body>
</html>

