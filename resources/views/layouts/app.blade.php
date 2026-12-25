<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $appSetting->app_name }} — {{ $appSetting->nama_sekolah }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui'] },
                    colors: {
                        emerald: { 950: '#062e24' },
                        navy: { 900: '#0f1f3a', 800: '#162a4a', 700: '#1e3a5f' },
                        gold: { 400: '#f0c24b', 500: '#d4a72c', 100: '#fdf6dd' }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak]{display:none !important;}
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .sidebar-link { display:flex; align-items:center; gap:.75rem; padding:.7rem 1rem; border-radius:.75rem; color:#cbd5e1; font-weight:500; transition:all .15s; }
        .sidebar-link:hover { background:rgba(255,255,255,.08); color:#fff; }
        .sidebar-link.active { background:linear-gradient(135deg,#059669,#10b981); color:#fff; box-shadow:0 8px 20px rgba(16,185,129,.25); }
        .card { background:#fff; border:1px solid #e5e7eb; border-radius:1rem; box-shadow:0 1px 2px rgba(15,23,42,.04); }
        .btn { display:inline-flex; align-items:center; gap:.5rem; padding:.6rem 1rem; border-radius:.7rem; font-weight:600; font-size:.875rem; transition:all .15s; border:1px solid transparent; }
        .btn-primary { background:#059669; color:#fff; } .btn-primary:hover{ background:#047857; }
        .btn-navy { background:#162a4a; color:#fff; } .btn-navy:hover{ background:#1e3a5f; }
        .btn-gold { background:#d4a72c; color:#fff; } .btn-gold:hover{ background:#b88f1f; }
        .btn-outline { background:#fff; color:#334155; border-color:#cbd5e1; } .btn-outline:hover{ background:#f8fafc; }
        .btn-danger { background:#dc2626; color:#fff; } .btn-danger:hover{ background:#b91c1c; }
        .input { width:100%; border:1px solid #cbd5e1; border-radius:.7rem; padding:.65rem .9rem; font-size:.9rem; outline:none; transition:all .15s; background:#fff; }
        .input:focus { border-color:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.12); }
        .label { display:block; font-size:.8rem; font-weight:600; color:#334155; margin-bottom:.35rem; }
        .badge { display:inline-flex; align-items:center; padding:.2rem .6rem; border-radius:999px; font-size:.72rem; font-weight:700; }
        @media print {
            .no-print { display:none !important; }
            /* Hilangkan padding sidebar (lg:pl-72) dan padding konten saat cetak agar area cetak tidak bergeser/terpotong. */
            .print-reset { padding:0 !important; margin:0 !important; max-width:none !important; }
            .print-area { margin:0 !important; padding:0 !important; }
            html, body { background:#fff !important; margin:0 !important; padding:0 !important; }
        }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <div x-data="{ sidebarOpen:false }" class="min-h-screen print-reset">
        <!-- Mobile overlay -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false" class="fixed inset-0 bg-slate-900/50 z-30 lg:hidden"></div>

        <!-- Sidebar -->
        <aside class="no-print fixed inset-y-0 left-0 z-40 w-72 bg-navy-900 text-white transform transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="h-full flex flex-col">
                <div class="px-6 py-5 border-b border-white/10">
                    <div class="flex items-center gap-3">
                        @if($appSetting->logo_url)
                            <img src="{{ $appSetting->logo_url }}" alt="Logo sekolah" class="w-11 h-11 rounded-xl object-contain bg-white/95 p-1 shadow-lg shadow-emerald-900/30 flex-shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg shadow-emerald-900/30 flex-shrink-0">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-extrabold text-lg tracking-tight leading-tight">{{ $appSetting->app_name }}</div>
                            <div class="text-[11px] text-slate-300 leading-tight">Sistem Informasi Catatan Kehadiran Anak</div>
                        </div>
                    </div>
                    <div class="mt-4 px-3 py-2.5 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-[11px] text-slate-400">Sekolah aktif</div>
                        <div class="text-sm font-semibold text-white truncate">{{ $appSetting->nama_sekolah }}</div>
                    </div>
                </div>

                <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-1 text-sm">
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Dashboard
                    </a>

                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Absensi</div>
                    <a href="{{ route('attendance.scan') }}" class="sidebar-link {{ request()->routeIs('attendance.scan*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        Scan QR / Barcode
                    </a>
                    <a href="{{ route('attendance.manual') }}" class="sidebar-link {{ request()->routeIs('attendance.manual*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        Absensi Manual
                    </a>

                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Data</div>
                    <a href="{{ route('students.index') }}" class="sidebar-link {{ request()->routeIs('students.index') || request()->routeIs('students.create') || request()->routeIs('students.edit') || request()->routeIs('students.cards') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        Data Siswa
                    </a>
                    <a href="{{ route('students.promote.form') }}" class="sidebar-link {{ request()->routeIs('students.promote.*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6M6 7l5 5-5 5"/></svg>
                        Naik Kelas
                    </a>

                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Laporan</div>
                    <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.index') || request()->routeIs('reports.print') || request()->routeIs('reports.export') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Rekap Bulanan/Semester
                    </a>
                    <a href="{{ route('reports.appreciation') }}" class="sidebar-link {{ request()->routeIs('reports.appreciation') || request()->routeIs('reports.certificate') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        Apresiasi Kehadiran
                    </a>

                    @if(auth()->user()->isOperator() || (auth()->user()->isSuperAdmin() && session('impersonated_school_id')))
                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Administrasi</div>
                    <a href="{{ route('teachers.index') }}" class="sidebar-link {{ request()->routeIs('teachers.*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Kelola Guru & Akun
                    </a>
                    <a href="{{ route('settings.edit') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Pengaturan Sekolah
                    </a>
                    @endif

                    @if(auth()->user()->isSuperAdmin())
                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Super Admin</div>
                    <a href="{{ route('platform.schools.index') }}" class="sidebar-link {{ request()->routeIs('platform.*') ? 'active' : '' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Manajemen Sekolah
                    </a>
                    @if(session('impersonated_school_id'))
                    <form method="POST" action="{{ route('platform.schools.stop-impersonate') }}" class="px-1 pt-2">
                        @csrf
                        <button class="w-full text-left sidebar-link bg-amber-500/10 border border-amber-400/20 text-amber-200 hover:bg-amber-500/20">Keluar Mode Impersonasi</button>
                    </form>
                    @endif
                    @endif
                </nav>

                <div class="p-4 border-t border-white/10">
                    <div class="flex items-center gap-3 px-2 mb-3">
                        <div class="w-10 h-10 rounded-full bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center font-bold text-emerald-300">
                            {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold truncate">{{ auth()->user()->nama }}</div>
                            <div class="text-[11px] text-slate-400">
                                {{ auth()->user()->role }}{{ auth()->user()->kelas_ampuan && auth()->user()->role === 'GURU' ? ' • Kelas '.auth()->user()->kelas_ampuan : '' }}
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('profile.password.edit') }}" class="w-full mb-2 flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-sm font-medium text-slate-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        Ganti Password
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-sm font-medium text-slate-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div class="lg:pl-72 min-h-screen flex flex-col">
            <!-- Topbar -->
            <header class="no-print sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-slate-200">
                <div class="px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <button @click="sidebarOpen=true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <div>
                            <h1 class="text-lg sm:text-xl font-extrabold text-navy-900 leading-tight">{{ $title ?? 'Dashboard' }}</h1>
                            <p class="text-xs text-slate-500 hidden sm:block">{{ $subtitle ?? $appSetting->nama_sekolah }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden md:block text-right">
                            <div class="text-xs text-slate-500">Waktu ({{ $appSetting->zona_waktu }})</div>
                            <div id="clockTop" class="text-sm font-bold text-navy-900 tabular-nums">--:--:--</div>
                        </div>
                        <div class="h-9 w-px bg-slate-200 hidden md:block"></div>
                        <div class="text-right">
                            <div class="text-[11px] text-slate-500">{{ $appSetting->tahun_ajaran ?? '' }}</div>
                            <div class="text-xs font-semibold text-emerald-700">{{ $appSetting->semester ?? '' }}</div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 print-reset">
                @if(session('success'))
                    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div class="text-sm font-medium">{{ session('success') }}</div>
                    </div>
                @endif
                @if(session('warning'))
                    <div class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.67 18h16.66a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>
                        <div class="text-sm font-medium">{{ session('warning') }}</div>
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-start gap-3">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div class="text-sm font-medium">{{ session('error') }}</div>
                    </div>
                @endif
                @if($errors->any())
                    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800">
                        <div class="font-semibold text-sm mb-1">Periksa kembali input Anda:</div>
                        <ul class="list-disc pl-5 text-sm space-y-0.5">
                            @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
                        </ul>
                    </div>
                @endif
                @if(session('wa_url'))
                    <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-200 flex items-center justify-between gap-4">
                        <div class="text-sm text-green-800 font-medium">Pesan WhatsApp siap dikirim ke orang tua.</div>
                        <a href="{{ session('wa_url') }}" target="_blank" class="btn btn-primary !py-2">Buka WhatsApp</a>
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="no-print px-6 py-4 text-center text-xs text-slate-500 border-t border-slate-200 bg-white">
                &copy; {{ date('Y') }} <span class="font-semibold text-slate-700">{{ $appSetting->app_name }}</span> — {{ $appSetting->nama_sekolah }}. Sistem Informasi Catatan Kehadiran Anak.
            </footer>
        </div>
    </div>

    <script>
        function updateClock() {
            const el = document.getElementById('clockTop');
            if (!el) return;
            const now = new Date();
            el.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute:'2-digit', second:'2-digit', timeZone: @json($appSetting->timezone) }) + ' {{ $appSetting->zona_waktu }}';
        }
        updateClock();
        setInterval(updateClock, 1000);
    </script>
    @stack('scripts')
</body>
</html>


