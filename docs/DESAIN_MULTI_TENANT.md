# Desain Multi-Tenant SICAKRA (Opsi 2)

Tujuan: satu instalasi aplikasi dipakai banyak sekolah, dengan **data terpisah** (siswa, guru, absensi, rekap, pengaturan), namun tetap satu codebase dan satu database.

## 1. Keputusan arsitektur utama

| Aspek | Pilihan | Alasan |
|---|---|---|
| Model tenant | **Shared database, shared schema + `school_id`** | Paling murah dioperasikan, backup/restore per sekolah tetap bisa, perubahan paling inkremental dari kode saat ini. |
| Identifikasi tenant | **Subdomain** (`{kode}.sicakra.id`) + fallback `?school=kode`/field login saat development | URL jelas; lokal tanpa wildcard DNS memakai kode sekolah + session. Cookie session tidak dishare antar subdomain (lihat §3.4). |
| Otoritas tenant | `TenantContext` (singleton) yang diisi middleware dari subdomain/session | Semua controller/memilih data memakai satu sumber kebenaran. |
| Isolation | **Global scope Eloquent** `TenantScope` pada semua model tenant + `where school_id` di query + scoped route binding | Menurunkan risiko kebocoran data antarsekolah/IDOR. |
| Role | Tambah `SUPER_ADMIN` (pengelola platform/sekolah), `OPERATOR` tetap admin sekolah, `GURU` tetap terbatas kelas ampuan | Pemisahan kepentingan. |
| Akun | `sihadir_users.school_id` **NOT NULL**. `SUPER_ADMIN` ditaruh di baris `schools` khusus `kode=pusat` (bukan NULL) | Unique komposit tetap berlaku; tidak ada masalah banyak NULL di MySQL. |
| NISN / username / NIP | Unik **per sekolah**: `(school_id, nisn)`, `(school_id, username)`, `(school_id, nip)` | Username/NIP/NISN bisa sama di sekolah berbeda. |
| QR | Payload QR = `SICAKRA|{kode_sekolah}|{nisn}` (bukan hanya NISN) | Scan tidak salah sekolah. Backward compatible: NISN polos masih diterima di tenant aktif. |
| Zona waktu & identitas | Pindah ke tabel `schools` (`timezone`, `kota`, `app_name`) | Menghilangkan hardcode `Asia/Makassar`, `Mataram`, `SICAKRA`, `SDN 36 Mataram`. |
| Backup | Per sekolah (default) + global untuk `SUPER_ADMIN` | Operator tidak secara tidak sengaja menimpa sekolah lain. |

## 2. Perubahan database (migrasi bertahap)

### 2.1 Tabel baru `schools`

```php
Schema::create('schools', function (Blueprint $table) {
    $table->id();
    $table->string('kode', 30)->unique();          // subdomain & login
    $table->string('nama_sekolah');
    $table->string('npsn')->nullable();
    $table->text('alamat')->nullable();
    $table->string('kota')->default('Mataram');
    $table->string('pemerintah_daerah')->nullable(); // kop surat, cth: "Pemerintah Kota Mataram"
    $table->string('kepala_sekolah')->nullable();
    $table->string('nip_kepsek')->nullable();
    $table->string('tahun_ajaran')->nullable();
    $table->string('semester')->default('Semester 1');
    $table->time('jam_masuk')->nullable();
    $table->time('jam_pulang')->nullable();
    $table->string('timezone', 50)->default('Asia/Makassar');
    $table->string('app_name', 80)->default('SICAKRA');
    $table->text('wa_template')->nullable();
    $table->boolean('aktif')->default(true);
    $table->boolean('platform')->default(false); // true hanya baris "pusat"
    $table->timestamps();
});
```

`school_settings` lama **dihapus** setelah data dipindah ke `schools` (termasuk `wa_template`, tahun ajaran, semester, jam masuk/pulang). `SchoolSetting::current()` diganti `TenantContext::school()` (kompatibilitas via method baru di model lama atau view sharing). Kode `kode` yang dipakai sebagai subdomain harus dicadangkan: `www`, `app`, `pusat`, `admin` tidak boleh dipakai sekolah.

Tabel `users`, `sessions`, `cache*`, `jobs*` **tidak perlu** `school_id` (default Laravel, bukan data tenant). `sessions` cukup menyimpan `tenant_school_id` di payload/session. `password_reset_tokens` memang dikonfigurasi di `config/auth.php`, tetapi `SihadirUser` tidak punya `email` dan tidak ada route/controller self-service reset—reset password saat ini hanya oleh admin (`TeacherController@resetPassword`). Jika nanti dibuat self-service, token harus diikat ke `(school_id, username)`.

Tabel `users` + model `app/Models/User.php` bawaan Laravel tidak dipakai (auth memakai `SihadirUser`); biarkan atau hapus saat cleanup, jangan sampai membingungkan provider.

### 2.2 Kolom `school_id`

- `sihadir_users`: `foreignId('school_id')` NOT NULL, `enum role` ditambah `SUPER_ADMIN`. Superadmin memakai `school_id` baris `schools` dengan `kode=pusat` (`platform=true`). Unique global `username` dan `nip` diganti unique komposit `(school_id, username)` dan `(school_id, nip)`; verifikasi level aplikasi juga tetap dipakai agar tidak bergantung pada perilaku NULL DB.
- `students`: `foreignId('school_id')`, unique `(school_id, nisn)` menggantikan `unique(nisn)`, index `(school_id, kelas)`.
- `attendances`: `foreignId('school_id')` (denormalisasi untuk index & scope), index `(school_id, tanggal)`, unique tetap `(student_id, tanggal)`; tambahkan index `(school_id, student_id, tanggal)`.
- `sessions` tidak perlu kolom tenant; `school_id` aktif disimpan di session (`tenant_school_id`).
- Semua row lama di-backfill ke sekolah default hasil konversi dari `school_settings`. `recorded_by` pada absensi lama juga ikut terscope (user lama → sekolah default).

Contoh migrasi ringkas (urutan aman):

```php
// 1) Buat schools, termasuk baris "pusat" + 1 sekolah hasil konversi school_settings
$schoolId = DB::table('schools')->insertGetId([...]);

// 2) Tambah kolom nullable + index dulu
Schema::table('students', function (Blueprint $table) {
    $table->foreignId('school_id')->after('id')->nullable();
    $table->index(['school_id', 'kelas']);
});
Schema::table('attendances', function (Blueprint $table) {
    $table->foreignId('school_id')->after('student_id')->nullable();
    $table->index(['school_id', 'tanggal']);
});
Schema::table('sihadir_users', function (Blueprint $table) {
    $table->foreignId('school_id')->after('id')->nullable();
    $table->index(['school_id', 'username']);
});

// 3) Backfill SEMUA tabel (attendances via join ke students)
DB::table('students')->update(['school_id' => $schoolId]);
DB::table('attendances')->update(['school_id' => $schoolId]);
DB::table('sihadir_users')->update(['school_id' => $schoolId]);

// 4) Baru ganti unique & NOT NULL & FK
Schema::table('students', function (Blueprint $table) {
    $table->dropUnique('students_nisn_unique');
    $table->unique(['school_id', 'nisn']);
    $table->foreignId('school_id')->nullable(false)->change();
    $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
});
// sihadir_users: dropUnique('sihadir_users_username_unique'), dropUnique('sihadir_users_nip_unique'),
// lalu unique(['school_id','username']), unique(['school_id','nip']), NOT NULL + FK.
// attendances: NOT NULL + FK ke schools (restrict/cascade sesuai kebijakan).
```

**Checklist migrasi aman (wajib sebelum produksi):**
- Backup DB penuh dulu; `SettingController@restore` lama harus dibekukan/diperbarui karena sekarang `TRUNCATE` global.
- Uji di **salinan DB produksi**: verifikasi row count `students`/`attendances`/`sihadir_users` sebelum vs sesudah backfill (tidak boleh berubah).
- Pastikan `schools` berisi 1 sekolah default + baris `pusat` sebelum backfill; tangani kasus `school_settings` kosong (pakai default).
- Drop unique lama dengan **nama index yang benar** (`students_nisn_unique`, `sihadir_users_username_unique`, `sihadir_users_nip_unique`).
- Deploy kode & migrasi **sinkron**: jangan hapus `school_settings` sebelum semua controller/view/AppServiceProvider membaca `TenantContext::school()`.
- Sediakan `down()` realistis dan uji rollback; pastikan engine InnoDB bila memakai FK.
- Mode fresh install (`migrate:fresh --seed`) juga harus diuji: seeder membuat `schools` default + `pusat`, lalu user/siswa dengan `school_id`.

## 3. Isolasi data (kunci keamanan)

### 3.1 `TenantContext`

```php
final class TenantContext
{
    private ?School $school = null;
    public function set(?School $school): void { $this->school = $school; }
    public function school(): ?School { return $this->school; }
    public function id(): ?int { return $this->school?->id; }
    public function timezone(): string { return $this->school?->timezone ?? config('app.timezone'); }
    public function kode(): ?string { return $this->school?->kode; }
    public function bypass(callable $cb): mixed { /* simpan, clear, jalankan, restore */ }
}
```

### 3.2 `TenantScope` + trait

```php
trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $q) {
            $id = app(TenantContext::class)->id();
            if ($id !== null) $q->where($q->getModel()->qualifyColumn('school_id'), $id);
        });
        static::creating(function (Model $m) {
            $m->school_id ??= app(TenantContext::class)->id();
        });
    }
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
}
```

Dipakai oleh `Student`, `Attendance`, `SihadirUser`. **Kontrak penting:**
- Scope **tidak boleh aktif** pada jalur login sebelum tenant diketahui; login mencari user eksplisit di `(school_id, username)` yang sudah ditentukan, bukan mengandalkan scope.
- `auth()->user()` dimuat by id dari session. Jika tenant aktif berubah tapi user tidak termasuk di sana → logout/403. Jangan biarkan scope menyembunyikan akun sendiri.
- `SUPER_ADMIN` (`school_id = pusat`) secara normal **tidak** ter-kena scope tenant; bypass dipakai eksplisit (`TenantContext::bypass()` / `withoutGlobalScope('school')`) hanya di jalur pusat/impersonate. Setiap bypass dicatat ke audit log.
- Semua helper statis yang query model tenant (mis. `kelasOptions()`) wajib scope-aware; dilarang query model tenant tanpa konteks kecuali bypass.

Route model binding mencakup **`Student`** (`siswa/*`, `reports/certificate/{student}`), **`Attendance`** (`absensi/{attendance}/pulang`, `/wa`), dan **`SihadirUser`** (`guru/{teacher}/*`). Semua otomatis 404 untuk tenant lain selama scope aktif; `EnsureSameTenant` tetap ditambahkan untuk tiga model tersebut sebagai lapisan kedua, terutama pada aksi tulis (`update`, `destroy`, `markPulang`, `sendWa`, `resetPassword`). Cek juga `attendance.recorded_by` dan `attendance.student` satu tenant.

### 3.3 Middleware

`ResolveTenant` (jalankan setelah `auth` untuk halaman internal, sebelum `auth` untuk login):
1. Jika subdomain ada dan bukan `www`/`app`/`pusat`: cari `School::where('kode', subdomain)->aktif()->firstOrFail()`.
2. Else jika `auth()->check()`: pakai `user()->school_id` (atau `session('impersonated_school_id')` untuk SUPER_ADMIN).
3. Else jika ada `?school=` / input `school_code`: pakai itu.
4. Simpan ke session `tenant_school_id`, set `TenantContext`.
5. Abort 404 jika sekolah tidak aktif/tidak ditemukan.

`EnsureSameTenant` untuk route binding: cek `route('student')->school_id === TenantContext::id()` (walau scope sudah menangani, ini audit belt-and-suspenders). Juga cek `attendance.recorded_by` dan `attendance.student` masih satu tenant dengan user yang sedang login.

**Urutan & prioritas resolver (kontrak tenancy):**
- `GET/POST /login` (`guest`): `web` → `tenantResolve` (dari subdomain/kode sekolah, **tanpa auth**) → login manual.
- Halaman internal: `web` → `auth` → `tenantResolve` → `ensureTenant` → `role`.
- `/pusat`: `web` → `auth` → `role:SUPER_ADMIN` → `tenantAdminMode` (boleh bypass scope).
- Prioritas sumber tenant: subdomain > `user.school_id` > session `impersonated_school_id` > input `?school=`/`school_code` saat login. Jika user login berasal dari tenant berbeda dengan subdomain yang dipakai → 403/logout, jangan diam-diam ganti konteks.
- **Impersonate**: set `impersonated_school_id` di session; identitas auth tetap SUPER_ADMIN; `TenantContext` memakai sekolah impersonasi; sediakan tombol “Kembali ke Pusat” yang menghapus key. Semua aksi tulis saat impersonate diaudit.
- Session driver `database`: default **cookie tidak dishare antar subdomain** (`SESSION_DOMAIN` kosong/per-host). Jika ingin login lintas subdomain, baru set domain `.sicakra.id` dengan sadar risiko session terbawa ke tenant lain. CSRF token mengikuti session.

## 4. Login & role

### 4.1 Login
- Form tambah field **Kode Sekolah** (tersembunyi/default jika subdomain dipakai).
- `AuthController@login`: cari sekolah by kode → cari user dengan `school_id` + username → `Hash::check`. `SUPER_ADMIN` login dengan kode `pusat` (atau subdomain `pusat`).
- `Auth::attempt` diganti login manual/unik ke `(school_id, username)` → `Hash::check` → `Auth::login($user, $remember)`. `remember` dipertahankan sebagai opsi; pastikan cookie remember tidak lintas tenant (terikat session/host).
- Session di-regenerate seperti sekarang, dan simpan `tenant_school_id` ke session.
- Custom user provider tetap pakai `SihadirUser` di `config/auth.php`; `retrieveByCredentials` menerima `school_code`/`school_id`, atau login sepenuhnya manual tanpa provider khusus. Untuk SUPER_ADMIN, query user memakai `withoutGlobalScope('school')`/bypass karena akunnya berada di sekolah `pusat`.
- Belum ada alur forgot-password self-service (`SihadirUser` tidak punya email); reset tetap lewat `TeacherController@resetPassword` oleh admin. Jika ditambahkan, token harus diikat ke `(school_id, username)`.

`RoleMiddleware` diperluas menerima `SUPER_ADMIN`; pastikan `SUPER_ADMIN` tidak bisa mengakses route OPERATOR/GURU tanpa impersonate sekolah tertentu.

### 4.3 Cache, queue, CLI
- **Cache**: saat ini tidak dipakai manual. Jika dipakai, key data tenant harus diawali `tenant:{id}:`; jangan andalkan prefix `APP_NAME` di `config/cache.php`.
- **Queue**: default `database`; belum ada job custom. Job wajib membawa `school_id` dan men-set `TenantContext` saat dijalankan, atau scope akan membaca/menulis data kosong/salah.
- **CLI/artisan**: tidak ada konteks tenant. Command maintenance harus iterasi per sekolah atau `bypass()` eksplisit dengan audit. `config/app.php` timezone tetap `UTC`; konversi per tenant hanya di boundary request (Carbon/JS), jangan `date_default_timezone_set` global.

### 4.2 Role matrix

| Role | Sekolah | Kelola sekolah | Siswa/absensi | Backup |
|---|---|---|---|---|
| SUPER_ADMIN | lintas (bypass scope) | Ya (CRUD sekolah, buat operator) | Lihat saja / impersonate | Global + per sekolah |
| OPERATOR | satu sekolah | Tidak | Penuh di sekolahnya | Per sekolah |
| GURU | satu sekolah | Tidak | Terbatas `kelas_ampuan` | Tidak |

Tambah middleware/route group:
- `Route::prefix('pusat')->middleware(['auth','role:SUPER_ADMIN'])->group(...)` → CRUD sekolah, reset password operator, impersonate.
- Route lama tetap `auth`, ditambah `tenant` (ResolveTenant + EnsureSameTenant).

## 5. Dampak per modul (file yang disentuh)

| Modul | Perubahan |
|---|---|
| `app/Models/School.php` (baru) | Model tenant + relasi `users`, `students`, `attendances`. |
| `app/Models/{Student,Attendance,SihadirUser}.php` | `use BelongsToSchool`. |
| `app/Models/SchoolSetting.php` | Dihapus/di-alias ke `School`. |
| `app/Http/Middleware/ResolveTenant.php`, `EnsureSameTenant.php` (baru) | Lihat §3.3. |
| `bootstrap/app.php` | Daftarkan alias `tenant`, urutan middleware, `TenantContext` binding di container. |
| `app/Providers/AppServiceProvider.php` | `View::share('appSetting', TenantContext::school())` + helper `tzone()`; hapus fallback hardcode SICAKRA/SDN 36. |
| `AuthController` | Login dengan kode sekolah. |
| `StudentController` | Validasi unique NISN → `Rule::unique('students','nisn')->where(fn($q)=>$q->where('school_id', tenant id))`; QR payload; `promoteTargets` tetap. |
| `AttendanceController` | `kelasOptions()` ambil kelas dari DB **tenant** (guru + siswa di sekolah aktif); scan lookup NISN ter-scope; `Carbon::today(tenant timezone())`. |
| `DashboardController`, `ReportController` | Semua `Carbon::now('Asia/Makassar')` → `TenantContext::timezone()`; scope otomatis via trait. |
| `SettingController` | Edit/update `schools` (bukan `school_settings`); backup/restore filter `school_id`, SUPER_ADMIN bisa global. |
| `TeacherController` | Buat/kelola akun hanya untuk sekolah aktif; unique username & nip → `(school_id, username)`/`(school_id, nip)`; role enum; cegah kelola user tenant lain lewat ID. |
| `AttendanceController::scanStore()` | Lookup NISN ter-scope; cek student & `recorded_by` satu tenant; QR payload baru + kompatibel NISN polos. |
| `DashboardController` | `Carbon::today(tenant timezone())`; recent attendance & student sudah ter-scope. |
| `ReportController` | `resolvePeriod()` pakai tenant timezone; `print()` lookup wali (`role=GURU`, `kelas_ampuan`) **terbatas tenant sekolah**; `certificate()` effectiveDays by student tenant, bukan global by kelas. |
| `routes/web.php` | Group `tenant`, group `pusat` untuk SUPER_ADMIN; scoping/binding untuk `student`, `attendance`, `teacher`. |
| View: `layouts/app.blade.php`, `auth/login.blade.php`, `dashboard/index.blade.php`, `attendance/scan.blade.php`, `settings/edit.blade.php`, `students/cards.blade.php`, `reports/index.blade.php`, `reports/print.blade.php`, `reports/certificate.blade.php` | Hilangkan hardcode SICAKRA/SDN 36/Mataram/WITA; pakai `$appSetting->app_name`, `nama_sekolah`, `pemerintah_daerah`, `kota`, `timezone`. Kop surat "Pemerintah Kota Mataram", label WITA di UI/pesan scan, dan JS clock (layout + dashboard) jadi dinamis. |
| `resources/views/schools/*` (baru) | CRUD sekolah, daftar sekolah, impersonate. |
| `database/seeders/DatabaseSeeder.php` | Seed sekolah default hasil konversi data lama; untuk uji seed 2 sekolah + user/siswa dummy. |
| `config/app.php`, `config/session.php`, `config/cache.php`, `config/queue.php` | `app.name`/timezone fallback netral; atur `SESSION_DOMAIN` per strategi §3.3; hindari cache key global; queue job membawa tenant. |
| `SettingController@backup/restore` | Lihat §5.1. Metadata backup + restore per tenant tanpa `TRUNCATE` global. |

### 5.1 Backup/restore per sekolah (spesifikasi aman)

Format baru (JSON):
```json
{
  "app": "SICAKRA",
  "schema_version": 2,
  "school_id": 7,
  "school_code": "sdn36",
  "exported_at": "2026-12-21 10:00:00",
  "school": { ... },
  "sihadir_users": [ ... school_id = 7 ... ],
  "students": [ ... school_id = 7 ... ],
  "attendances": [ ... school_id = 7 ... ]
}
```

Aturan:
- Backup Operator hanya berisi data tenant aktif (termasuk row `schools` itu). Backup global hanya SUPER_ADMIN.
- Restore Operator: verifikasi `school_code` == tenant aktif, lalu dalam satu transaksi **hapus/replace hanya baris dengan `school_id` itu**; jangan `TRUNCATE` tabel. SUPER_ADMIN boleh memilih sekolah tujuan dengan konfirmasi eksplisit.
- Hindari `SET FOREIGN_KEY_CHECKS=0` yang MySQL-spesifik; hapus dalam urutan anak→induk (`attendances` → `students`/`users` → `school`) dan tangani duplicate ID saat insert.
- File backup lama (tanpa `school_code`) hanya bisa dipulihkan SUPER_ADMIN ke sekolah yang dipilih secara manual + konfirmasi.
- Simpan `schema_version` untuk migrasi format di masa depan.

## 6. Payload QR (kompatibel)

Format baru: `SICAKRA|{kode}|{nisn}`. Di `AttendanceController@scanStore`:
```php
$raw = trim($data['nisn']);
if (str_starts_with($raw, 'SICAKRA|')) {
    [, $kode, $nisn] = explode('|', $raw, 3);
    if ($kode !== TenantContext::kode()) { /* tolak: QR sekolah lain */ }
    $raw = $nisn;
}
$student = Student::where('nisn', $raw)->first(); // sudah ter-scope
```
Generator kartu (`resources/views/students/cards.blade.php`) harus menghasilkan payload baru (`SICAKRA|{{ kode }}|{{ nisn }}`) sambil tetap menampilkan NISN manusiawi di kartu. Scanner: trim whitespace, terima payload baru, tolak dengan pesan jelas “QR milik sekolah lain” bila kode tidak cocok, dan fallback NISN polos hanya jika tenant sudah ter-resolve (aman karena query sudah ter-scope). Perbarui teks bantuan di halaman scan.

## 6.1 Kriteria uji keamanan minimum

- IDOR: akses `student`, `attendance`, `teacher` milik sekolah A dari sekolah B → 404/403 untuk semua endpoint (edit, update, destroy, markPulang, sendWa, certificate, resetPassword).
- Scan QR sekolah A saat tenant aktif sekolah B → ditolak.
- Login dengan username sama di dua sekolah berbeda → masuk ke tenant sesuai kode, data tidak tercampur.
- SUPER_ADMIN tanpa konteks tenant tidak bisa mutasi data sekolah; setelah impersonate, audit log tercatat dan tombol “Kembali ke Pusat” bekerja.
- Backup/restore satu tenant tidak menyentuh tenant lain (verifikasi row count tenant lain sebelum/sesudah).
- Rekap/print/sertifikat: wali kelas diambil dari tenant aktif (termasuk `kelas_ampuan` multi-koma/`ALL`).
- Grep akhir: tidak ada `Asia/Makassar`, `WITA`, `Mataram`, `SDN 36`, `SICAKRA` hardcode di jalur data tenant (kecuali nilai default/env yang memang disengaja).

## 7. Rencana implementasi bertahap

1. **Fase 0 — Rapikan hardcode**: timezone, nama app, kota dari pengaturan (bisa dilakukan sebelum multi-tenant).
2. **Fase 1 — Schema & backfill**: `schools`, `school_id`, unique NISN, FK, data lama → satu sekolah default.
3. **Fase 2 — Tenant core**: `TenantContext`, `TenantScope`, middleware, registrasi di `bootstrap/app.php`. Uji secara manual: akun sekolah A tidak melihat data B.
4. **Fase 3 — Auth & SUPER_ADMIN**: login kode sekolah, role baru, CRUD sekolah, impersonate.
5. **Fase 4 — Controller & view**: sesuaikan daftar file di §5 (≈28–35 file), QR payload, backup/restore per sekolah.
6. **Fase 5 — Uji & rollout**: jalankan kriteria §6.1 pada 2 sekolah demo (termasuk login username sama, IDOR, QR, print wali kelas, sertifikat, backup/restore), checklist migrasi aman §2.2 di salinan DB produksi, grep hardcode, lalu deploy produksi dengan maintenance window.

Daftar file terdampak (perkiraan): migrasi baru 3–6 file; model 5; infra auth/tenant 3–5; controller 7; route 1; view 10–12; seeder/config 2–3. Hotspot: unique global, `SchoolSetting::current()`, `kelasOptions()`, backup/restore truncate, route binding, timezone/branding.

**Status (update):** Fase 0–4 sudah diterapkan di kode (schema/migrasi tenant, `TenantContext`/scope, middleware tenant + audit, login kode sekolah, role/area pusat super admin, penyesuaian controller/view utama, QR payload tenant-aware, backup/restore per tenant). Validasi Fase 5 untuk kriteria keamanan §6.1 sudah dijalankan pada 2 sekolah uji di environment lokal (17/17 lulus, transaksi di-rollback). Yang masih tersisa untuk produksi: uji restore pada salinan DB produksi, checklist migrasi aman §2.2, dan deploy dengan maintenance window.

Catatan implementasi saat ini:
- Tabel `schools` + `school_id` tenant sudah dipakai; model tenant memakai scope sekolah.
- `school_settings` masih dipertahankan untuk kompatibilitas lama, tetapi alur utama aplikasi sudah memakai konteks `School`/tenant.
- Login memakai kode sekolah (`pusat` untuk super admin). Super admin mengelola sekolah lewat `/pusat` dan bisa impersonasi tenant.
- Aksi tulis saat impersonasi / bypass tenant dicatat ke channel log `audit` (`storage/logs/audit.log`) lewat middleware `tenant.audit`.
- Backup/restore sudah per-tenant (dengan metadata `school_code`/schema) dan menolak restore lintas sekolah. Tetap uji restore pada salinan data sebelum produksi.

## 8. Risiko & mitigasi

| Risiko | Mitigasi |
|---|---|
| Lupa `where school_id` di query | Global scope + test otomatis "tenant A tidak melihat B" per endpoint. |
| SUPER_ADMIN tidak sengaja mengubah data sekolah | Scope aktif kecuali `TenantContext::bypass()` eksplisit; setiap bypass butuh audit log. |
| NISN / username / NIP sama lintas sekolah | Unique komposit `(school_id, nisn)`, `(school_id, username)`, `(school_id, nip)` + QR menyertakan kode sekolah. |
| Subdomain tidak tersedia di lokal | Fallback `?school=kode` + session; produksi pakai wildcard DNS. |
| Backup lama Restore menimpa semua sekolah | Format baru §5.1; restore lama hanya SUPER_ADMIN + konfirmasi; `TRUNCATE` global dihapus. |
| `kelasOptions()` mengambil kelas lintas sekolah | Filter `SihadirUser` & `Student` by tenant aktif (global scope menangani, tetap uji); `ALL`/multi-kelas tetap didukung. |
| `recorded_by` user tenant lain | Validasi user saat scan/manual + FK & scope; cek saat restore/import. |
| Session/CSRF terbawa lintas subdomain | Session per host (default), impersonate eksplisit, uji login/logout tiap tenant. |
| Cache/queue/CLI tanpa tenant | Key cache `tenant:{id}:`; job membawa `school_id`; command iterasi/bypass + audit. |
| Unik constraint `SUPER_ADMIN` NULL | Superadmin di baris `schools` `pusat`, `school_id` NOT NULL + validasi aplikasi. |
| Timezone/branding tersisa hardcode | Uji grep `Asia/Makassar`, `WITA`, `Mataram`, `SDN 36`, `SICAKRA` di view/controller/seeders/pesan WA-scan setelah implementasi; label waktu dari `TenantContext::timezone()`. |

## 9. Estimasi

- Fase 0: 0,5–1 hari.
- Fase 1–2: 2–3 hari.
- Fase 3: 1–2 hari.
- Fase 4: 2–3 hari.
- Fase 5: 1–2 hari.
Total ± 7–11 hari kerja untuk implementasi penuh + pengujian.

> Catatan: dokumen ini adalah rancangan yang sudah diselaraskan dengan implementasi aktual (middleware, auth, migrasi, seeder, view, backup/restore, audit). Perubahan multi-tenant sudah diterapkan di codebase; perubahan sebelumnya (menu naik kelas, daftar kelas dari guru) tetap berlaku.

## 10. Ringkasan hasil validasi & keputusan tambahan

- Login **tidak** bisa pakai `Auth::attempt` biasa: pakai login manual ke `(school_id, username)` + `Hash::check` + `Auth::login`.
- `SUPER_ADMIN` tidak memakai `school_id = NULL`; gunakan baris `schools` `kode=pusat` agar unique komposit tetap valid.
- `ResolveTenant` harus berjalan sebelum `auth` untuk login dan sesudah `auth` untuk halaman internal; prioritas sumber tenant dan aturan impersonate di §3.3.
- Binding `student`, `attendance`, `teacher` semuanya harus ter-scope + `EnsureSameTenant` (IDOR antar tenant).
- `attendances.recorded_by` dan `students`/`users` wajib satu tenant; `kelasOptions()` scope-aware.
- Backup baru per sekolah; restore lama (global `TRUNCATE`) harus dinonaktifkan/dibatasi SUPER_ADMIN.
- Semua hardcode timezone/branding (termasuk `attendance/scan.blade.php`, JS clock, seeder, pesan WA/scan, nama file backup) masuk daftar perubahan.
- Urutan migrasi di §2.2 **belum aman** jika dijalankan apa adanya; checklist + uji salinan DB produksi wajib (backfill semua tabel, nama index unik, deploy kode sinkron).
- Hasil uji lokal Fase 5 (2 tenant + pusat, transaksi di-rollback): login username sama di dua sekolah, isolasi dashboard/daftar siswa/backup, IDOR student/attendance/teacher, penolakan QR lintas sekolah, impersonasi & kembali ke pusat — semuanya lulus (17/17).
- Audit bypass/impersonasi: `AuditTenantAction` (`tenant.audit`) mencatat aksi POST/PUT/PATCH/DELETE ke `storage/logs/audit.log` pada area pusat dan saat impersonasi; tidak mencatat isi request (password/token).
