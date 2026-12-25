<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Platform\SchoolController as PlatformSchoolController;
use App\Http\Controllers\Platform\SchoolUserController as PlatformSchoolUserController;

Route::get('/', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect()->route('login');
    }
    if ($user->isSuperAdmin() && ! session()->has('impersonated_school_id')) {
        return redirect()->route('platform.schools.index');
    }
    return redirect()->route('dashboard');
});

Route::middleware(['guest', 'tenant:guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil/password', [ProfileController::class, 'editPassword'])->name('profile.password.edit');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

Route::middleware(['auth', 'tenant', 'tenant.same', 'tenant.audit'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Absensi (Operator & Guru)
    Route::get('/absensi/scan', [AttendanceController::class, 'scanPage'])->name('attendance.scan');
    Route::post('/absensi/scan', [AttendanceController::class, 'scanStore'])->name('attendance.scan.store');
    Route::get('/absensi/manual', [AttendanceController::class, 'manual'])->name('attendance.manual');
    Route::post('/absensi/manual', [AttendanceController::class, 'manualStore'])->name('attendance.manual.store');
    Route::post('/absensi/{attendance}/pulang', [AttendanceController::class, 'markPulang'])->name('attendance.pulang');
    Route::get('/absensi/{attendance}/wa', [AttendanceController::class, 'sendWa'])->name('attendance.wa');

    // Data Siswa (Operator & Guru; dibatasi kelas di controller)
    Route::get('/siswa/kartu-qr', [StudentController::class, 'cards'])->name('students.cards');
    Route::get('/siswa/naik-kelas', [StudentController::class, 'promoteForm'])->name('students.promote.form');
    Route::post('/siswa/naik-kelas', [StudentController::class, 'promote'])->name('students.promote');
    Route::resource('siswa', StudentController::class)->names('students')->parameters(['siswa' => 'student'])->except(['show']);

    // Rekap & Apresiasi (Operator & Guru)
    Route::get('/rekap', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/rekap/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/rekap/cetak', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/apresiasi', [ReportController::class, 'appreciation'])->name('reports.appreciation');
    Route::get('/apresiasi/sertifikat/{student}', [ReportController::class, 'certificate'])->name('reports.certificate');

    // Khusus Operator (Super Admin bisa saat impersonasi)
    Route::middleware('role:OPERATOR,SUPER_ADMIN')->group(function () {
        Route::resource('guru', TeacherController::class)->names('teachers')->parameters(['guru' => 'teacher'])->except(['show']);
        Route::post('/guru/{teacher}/reset-password', [TeacherController::class, 'resetPassword'])->name('teachers.reset-password');

        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::post('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/pengaturan/backup', [SettingController::class, 'backup'])->name('settings.backup');
        Route::post('/pengaturan/restore', [SettingController::class, 'restore'])->name('settings.restore');
    });
});

Route::prefix('pusat')->name('platform.')->middleware(['auth', 'tenant:platform', 'role:SUPER_ADMIN', 'tenant.audit'])->group(function () {
    Route::get('/sekolah', [PlatformSchoolController::class, 'index'])->name('schools.index');
    Route::get('/sekolah/buat', [PlatformSchoolController::class, 'create'])->name('schools.create');
    Route::post('/sekolah', [PlatformSchoolController::class, 'store'])->name('schools.store');
    Route::get('/sekolah/{school}/edit', [PlatformSchoolController::class, 'edit'])->name('schools.edit');
    Route::put('/sekolah/{school}', [PlatformSchoolController::class, 'update'])->name('schools.update');
    Route::post('/sekolah/{school}/impersonate', [PlatformSchoolController::class, 'impersonate'])->name('schools.impersonate');

    Route::get('/sekolah/{school}/akun', [PlatformSchoolUserController::class, 'index'])->name('schools.users.index');
    Route::get('/sekolah/{school}/akun/buat', [PlatformSchoolUserController::class, 'create'])->name('schools.users.create');
    Route::post('/sekolah/{school}/akun', [PlatformSchoolUserController::class, 'store'])->name('schools.users.store');
    Route::get('/sekolah/{school}/akun/{user}/edit', [PlatformSchoolUserController::class, 'edit'])->name('schools.users.edit');
    Route::put('/sekolah/{school}/akun/{user}', [PlatformSchoolUserController::class, 'update'])->name('schools.users.update');
    Route::delete('/sekolah/{school}/akun/{user}', [PlatformSchoolUserController::class, 'destroy'])->name('schools.users.destroy');
    Route::post('/sekolah/{school}/akun/{user}/reset-password', [PlatformSchoolUserController::class, 'resetPassword'])->name('schools.users.reset-password');

    Route::post('/impersonate/keluar', [PlatformSchoolController::class, 'stopImpersonate'])->name('schools.stop-impersonate');
});
