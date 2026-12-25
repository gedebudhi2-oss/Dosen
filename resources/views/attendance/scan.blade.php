@extends('layouts.app')
@section('content')
@php $title = 'Scan QR / Barcode'; $subtitle = 'Catat kehadiran datang & pulang siswa'; @endphp

<div class="space-y-6" x-data="scanApp()" x-init="init()">
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Scanner -->
        <div class="xl:col-span-2 space-y-4">
            <div class="card p-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="font-bold text-slate-900 text-lg">Pemindai QR / Barcode</h2>
                        <p class="text-sm text-slate-500">Arahkan kamera ke kartu QR siswa, atau gunakan input NISN.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-slate-600 font-medium">Mode:</span>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                            <button type="button" @click="mode='datang'" :class="mode==='datang' ? 'bg-emerald-600 text-white shadow' : 'text-slate-600 hover:bg-white'" class="px-4 py-2 rounded-md text-sm font-semibold transition">Datang</button>
                            <button type="button" @click="mode='pulang'" :class="mode==='pulang' ? 'bg-navy-800 text-white shadow' : 'text-slate-600 hover:bg-white'" class="px-4 py-2 rounded-md text-sm font-semibold transition" style="--tw-bg-opacity:1;">Pulang</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <div id="qr-reader" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-900" style="min-height: 280px;"></div>
                        <div class="mt-3 flex gap-2">
                            <button type="button" @click="startScanner()" class="btn btn-primary flex-1 justify-center" id="btnStartScan">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Mulai Kamera
                            </button>
                            <button type="button" @click="stopScanner()" class="btn btn-outline justify-center" id="btnStopScan">Stop</button>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Izinkan akses kamera pada browser. Scanner juga mendukung barcode/QR.</p>
                    </div>

                    <div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <label class="label">Input / Scan NISN Manual (USB Scanner)</label>
                            <form @submit.prevent="submitNisn()" class="flex gap-2">
                                <input type="text" x-model="nisn" id="nisnInput" class="input" placeholder="Ketik/scan NISN lalu Enter" autocomplete="off" autofocus>
                                <button type="submit" class="btn btn-navy shrink-0" :disabled="loading">
                                    <span x-show="!loading">Kirim</span>
                                    <span x-show="loading">...</span>
                                </button>
                            </form>
                            <p class="text-xs text-slate-500 mt-2">Tips: fokuskan kursor di kolom ini saat pakai scanner USB.</p>
                        </div>

                        <div class="mt-4 p-4 rounded-xl border" :class="resultBoxClass()" x-show="message" x-cloak>
                            <div class="flex items-start gap-3">
                                <div class="mt-0.5" x-html="resultIcon()"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold text-sm" x-text="message"></div>
                                    <template x-if="result && result.student">
                                        <div class="mt-2 text-xs space-y-0.5 opacity-90">
                                            <div><span class="font-medium">Nama:</span> <span x-text="result.student.nama"></span></div>
                                            <div><span class="font-medium">NISN:</span> <span x-text="result.student.nisn"></span> &middot; <span class="font-medium">Kelas:</span> <span x-text="result.student.kelas"></span></div>
                                            <div x-show="result.attendance && result.attendance.jam_datang"><span class="font-medium">Jam datang:</span> <span x-text="(result.attendance.jam_datang||'').substring(0,5)"></span></div>
                                            <div x-show="result.attendance && result.attendance.jam_pulang"><span class="font-medium">Jam pulang:</span> <span x-text="(result.attendance.jam_pulang||'').substring(0,5)"></span></div>
                                        </div>
                                    </template>
                                    <template x-if="result && result.wa_url">
                                        <a :href="result.wa_url" target="_blank" class="inline-flex mt-3 items-center gap-2 px-3 py-2 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700">
                                            Kirim WhatsApp ke Orang Tua
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed">
                            <span class="font-bold">Penguncian ganda aktif:</span> setiap siswa hanya bisa absen <b>1x datang</b> dan <b>1x pulang</b> per hari. Scan ganda pada mode yang sama akan ditolak dan menampilkan jam tercatat sebelumnya.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent -->
        <div class="card">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-bold text-slate-900">Riwayat Scan Hari Ini</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ \Carbon\Carbon::parse($today)->locale('id')->translatedFormat('d F Y') }}</p>
            </div>
            <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto" id="recentList">
                @forelse($recent as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-slate-800 truncate">{{ $row->student->nama ?? '-' }}</div>
                            <div class="text-xs text-slate-500">Kls {{ $row->student->kelas ?? '-' }} &middot; {{ $row->statusLabel() }}</div>
                        </div>
                        <div class="text-right text-xs text-slate-600 tabular-nums">
                            <div>Dtg: {{ $row->jam_datang ? substr($row->jam_datang,0,5) : '-' }}</div>
                            <div>Plg: {{ $row->jam_pulang ? substr($row->jam_pulang,0,5) : '-' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500" id="recentEmpty">Belum ada data hari ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function scanApp() {
    return {
        mode: 'datang',
        nisn: '',
        loading: false,
        message: '',
        level: 'success',
        result: null,
        html5QrCode: null,
        scanning: false,
        lastScan: '',
        lastScanAt: 0,
        _audioCtx: null,

        init() {
            // "Unlock" audio saat ada interaksi pertama agar bunyi scan kamera tidak diblokir browser.
            const unlock = () => { this.unlockAudio(); window.removeEventListener('pointerdown', unlock); window.removeEventListener('keydown', unlock); };
            window.addEventListener('pointerdown', unlock, { once: true });
            window.addEventListener('keydown', unlock, { once: true });
        },

        unlockAudio() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!this._audioCtx || this._audioCtx.state === 'closed') {
                    this._audioCtx = new AudioCtx();
                }
                if (this._audioCtx.state === 'suspended') {
                    this._audioCtx.resume().catch(() => {});
                }
            } catch (e) {}
        },

        resultBoxClass() {
            if (this.level === 'success') return 'bg-emerald-50 border-emerald-200 text-emerald-900';
            if (this.level === 'warning') return 'bg-amber-50 border-amber-200 text-amber-900';
            return 'bg-rose-50 border-rose-200 text-rose-900';
        },
        resultIcon() {
            if (this.level === 'success') return '<svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            if (this.level === 'warning') return '<svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.67 18h16.66a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>';
            return '<svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        },

        async submitNisn(nisnOverride = null) {
            const nisn = (nisnOverride || this.nisn || '').trim();
            if (!nisn) return;
            this.unlockAudio();
            // debounce same scan within 3 seconds
            const now = Date.now();
            if (nisn === this.lastScan && (now - this.lastScanAt) < 3000) return;
            this.lastScan = nisn; this.lastScanAt = now;

            this.loading = true;
            try {
                // Pakai URL halaman saat ini (GET/POST endpoint sama) agar tetap benar
                // meskipun APP_URL/host/port/subfolder berbeda.
                const scanUrl = window.location.pathname;
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ nisn: nisn, mode: this.mode })
                });

                const contentType = res.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    if (res.status === 419) {
                        this.level = 'error';
                        this.message = 'Sesi kedaluwarsa (CSRF). Muat ulang halaman lalu coba lagi.';
                    } else if (res.status === 401 || res.redirected) {
                        this.level = 'error';
                        this.message = 'Sesi login berakhir. Silakan muat ulang halaman dan login kembali.';
                    } else {
                        this.level = 'error';
                        this.message = 'Gagal mengirim data (HTTP ' + res.status + '). Muat ulang halaman lalu coba lagi.';
                    }
                    this.playBeep(false);
                    return;
                }

                const data = await res.json();
                this.result = data;
                this.message = data.message || (data.ok ? 'Berhasil.' : 'Terjadi kesalahan.');
                this.level = data.level || (data.ok ? 'success' : 'error');
                if (data.ok) this.nisn = '';
                this.prependRecent(data);
                this.playBeep(data.ok);
            } catch (e) {
                this.level = 'error';
                this.message = 'Gagal mengirim data. Periksa koneksi. (' + (e && e.message ? e.message : 'network error') + ')';
                this.playBeep(false);
            } finally {
                this.loading = false;
                document.getElementById('nisnInput').focus();
            }
        },

        prependRecent(data) {
            if (!data || !data.student) return;
            const list = document.getElementById('recentList');
            const empty = document.getElementById('recentEmpty');
            if (empty) empty.remove();
            const dtg = data.attendance && data.attendance.jam_datang ? data.attendance.jam_datang.substring(0,5) : '-';
            const plg = data.attendance && data.attendance.jam_pulang ? data.attendance.jam_pulang.substring(0,5) : '-';
            const status = data.attendance ? (data.attendance.status === 'H' ? 'Hadir' : data.attendance.status) : '-';
            const el = document.createElement('div');
            el.className = 'px-5 py-3 flex items-center justify-between gap-3 bg-emerald-50/50';
            el.innerHTML = `<div class="min-w-0"><div class="font-semibold text-sm text-slate-800 truncate">${this.escapeHtml(data.student.nama)}</div><div class="text-xs text-slate-500">Kls ${this.escapeHtml(data.student.kelas)} &middot; ${status}</div></div><div class="text-right text-xs text-slate-600 tabular-nums"><div>Dtg: ${dtg}</div><div>Plg: ${plg}</div></div>`;
            list.prepend(el);
        },

        escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); },

        playBeep(ok) {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!this._audioCtx || this._audioCtx.state === 'closed') {
                    this._audioCtx = new AudioCtx();
                }
                const ctx = this._audioCtx;
                const start = async () => {
                    if (ctx.state === 'suspended') {
                        try { await ctx.resume(); } catch (e) {}
                    }
                    const playTone = (freq, startAt, duration, volume = 0.12) => {
                        const o = ctx.createOscillator();
                        const g = ctx.createGain();
                        o.connect(g); g.connect(ctx.destination);
                        o.type = 'sine';
                        o.frequency.setValueAtTime(freq, startAt);
                        g.gain.setValueAtTime(0.0001, startAt);
                        g.gain.exponentialRampToValueAtTime(volume, startAt + 0.01);
                        g.gain.exponentialRampToValueAtTime(0.0001, startAt + duration);
                        o.start(startAt);
                        o.stop(startAt + duration + 0.02);
                    };

                    const t = ctx.currentTime + 0.01;
                    if (ok) {
                        // Dua nada naik agar jelas terdengar sebagai "scan berhasil"
                        playTone(880, t, 0.12, 0.14);
                        playTone(1320, t + 0.14, 0.18, 0.14);
                    } else {
                        playTone(220, t, 0.25, 0.10);
                    }
                };
                start();
            } catch(e) {}
        },

        async startScanner() {
            if (this.scanning) return;
            this.unlockAudio();
            const elId = 'qr-reader';
            if (!this.html5QrCode) this.html5QrCode = new Html5Qrcode(elId);
            try {
                await this.html5QrCode.start(
                    { facingMode: "environment" },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => { this.submitNisn(decodedText); },
                    () => {}
                );
                this.scanning = true;
            } catch (err) {
                this.message = 'Tidak dapat mengakses kamera: ' + err;
                this.level = 'error';
            }
        },

        async stopScanner() {
            if (this.html5QrCode && this.scanning) {
                try { await this.html5QrCode.stop(); } catch(e) {}
                this.scanning = false;
            }
        }
    }
}
</script>
@endpush
@endsection
