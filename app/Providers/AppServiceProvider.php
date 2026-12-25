<?php

namespace App\Providers;

use App\Models\School;
use App\Models\SchoolSetting;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        View::composer('*', function ($view): void {
            $context = app(TenantContext::class);
            $school = $context->school();

            if (! $school) {
                try {
                    // Fallback aman: pakai sekolah default (mis. CLI / sebelum tenant resolve).
                    $school = School::query()->where('platform', false)->orderBy('id')->first();
                } catch (\Throwable $e) {
                    $school = null;
                }
            }

            // Kompatibilitas view lama yang masih memakai $appSetting.
            $appSetting = $school ?: $this->fallbackSetting();
            $view->with('appSetting', $appSetting);
            $view->with('tenantSchool', $school);
        });
    }

    private function fallbackSetting(): object
    {
        try {
            return SchoolSetting::current();
        } catch (\Throwable $e) {
            return new SchoolSetting([
                'app_name' => config('app.name', 'SICAKRA'),
                'nama_sekolah' => 'Nama Sekolah',
                'npsn' => '-',
                'alamat' => '-',
                'kota' => '-',
                'pemerintah_daerah' => 'Pemerintah Daerah',
                'kepala_sekolah' => '-',
                'nip_kepsek' => '-',
                'tahun_ajaran' => date('Y') . '/' . (date('Y') + 1),
                'semester' => 'Semester 1',
                'jam_masuk' => '07:30:00',
                'jam_pulang' => '12:00:00',
                'timezone' => config('app.timezone', 'UTC'),
            ]);
        }
    }
}
