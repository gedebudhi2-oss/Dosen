<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ $appSetting->app_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Plus Jakarta Sans','ui-sans-serif','system-ui'] }, colors: { navy:{900:'#0f1f3a',800:'#162a4a'} } } } }
    </script>
    <style>body{font-family:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-100">
    <div class="min-h-screen flex">
        <!-- Left panel -->
        <div class="hidden lg:flex lg:w-1/2 bg-navy-900 text-white relative overflow-hidden p-12 flex-col justify-between">
            <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ $appSetting->login_image_url ?? asset('images/login-default.svg') }}');"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-navy-900/80 via-navy-900/70 to-navy-900/90"></div>
            <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 20% 20%, #34d399 0, transparent 35%), radial-gradient(circle at 80% 30%, #f0c24b 0, transparent 25%), radial-gradient(circle at 50% 80%, #34d399 0, transparent 30%);"></div>
            <div class="relative">
                <div class="flex items-center gap-4">
                    @if($appSetting->logo_url)
                        <img src="{{ $appSetting->logo_url }}" alt="Logo sekolah" class="w-14 h-14 rounded-2xl object-contain bg-white/95 p-1.5 shadow-xl shadow-emerald-900/30 flex-shrink-0">
                    @else
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-xl shadow-emerald-900/30 flex-shrink-0">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                    @endif
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight">{{ $appSetting->app_name }}</h1>
                        <p class="text-emerald-200 text-sm">Sistem Informasi Catatan Kehadiran Anak</p>
                    </div>
                </div>

                <div class="mt-14 max-w-md">
                    <p class="text-emerald-300 font-semibold text-sm tracking-wide uppercase mb-3">Platform Absensi Sekolah</p>
                    <h2 class="text-4xl font-extrabold leading-tight mb-4">Absensi siswa lebih rapi, cepat, dan mudah dipantau.</h2>
                    <p class="text-slate-300 leading-relaxed">Catat kehadiran datang & pulang, rekap bulanan/semester, kirim notifikasi WhatsApp ke orang tua, hingga cetak apresiasi kehadiran.</p>
                </div>
            </div>

            <div class="relative space-y-4">
                <div class="flex items-start gap-3 text-sm text-slate-200">
                    <span class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center flex-shrink-0">&#10003;</span>
                    <span>Scan QR/barcode & input NISN untuk absensi datang/pulang</span>
                </div>
                <div class="flex items-start gap-3 text-sm text-slate-200">
                    <span class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center flex-shrink-0">&#10003;</span>
                    <span>Rekap kehadiran bulanan & semester + ekspor CSV</span>
                </div>
                <div class="flex items-start gap-3 text-sm text-slate-200">
                    <span class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center flex-shrink-0">&#10003;</span>
                    <span>Sertifikat apresiasi & notifikasi WhatsApp orang tua</span>
                </div>
                <p class="text-xs text-slate-400 pt-4">&copy; {{ date('Y') }} Aku Bisa</p>
            </div>
        </div>

        <!-- Right panel / form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-md">
                <div class="lg:hidden h-32 mb-6 rounded-2xl bg-cover bg-center relative overflow-hidden shadow-sm" style="background-image: url('{{ $appSetting->login_image_url ?? asset('images/login-default.svg') }}');">
                    <div class="absolute inset-0 bg-navy-900/45"></div>
                </div>
                <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
                    @if($appSetting->logo_url)
                        <img src="{{ $appSetting->logo_url }}" alt="Logo sekolah" class="w-12 h-12 rounded-2xl object-contain bg-white border border-slate-200 p-1 shadow flex-shrink-0">
                    @else
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center shadow flex-shrink-0">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                    @endif
                    <div>
                        <div class="text-2xl font-extrabold text-navy-900">{{ $appSetting->app_name }}</div>
                        <div class="text-xs text-slate-500">Sistem Informasi Catatan Kehadiran Anak</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
                    <div class="mb-6">
                        <h2 class="text-2xl font-extrabold text-slate-900">Masuk ke akun</h2>
                        <p class="text-slate-500 text-sm mt-1">Gunakan akun Operator atau Guru Kelas Anda.</p>
                    </div>

                    @if($errors->any())
                        <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kode Sekolah</label>
                            <input type="text" name="school_code" value="{{ old('school_code', $selectedSchoolCode ?? '') }}" autofocus
                                   class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                   placeholder="Contoh: {{ optional(($schools ?? collect())->firstWhere('platform', false))->kode ?? 'kode-sekolah' }} atau pusat">
                            <p class="mt-1 text-xs text-slate-500">Gunakan kode sekolah. Super admin memakai kode <span class="font-semibold">pusat</span>.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Username</label>
                            <input type="text" name="username" value="{{ old('username') }}" required
                                   class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                   placeholder="Masukkan username">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                            <input type="password" name="password" required
                                   class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                   placeholder="Masukkan password">
                        </div>
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                Ingat saya
                            </label>
                        </div>
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 rounded-xl transition shadow-sm shadow-emerald-600/20">
                            Masuk
                        </button>
                    </form>
                </div>

                <p class="mt-6 text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} {{ $appSetting->app_name }} &middot; Aku Bisa
                </p>
            </div>
        </div>
    </div>
</body>
</html>
