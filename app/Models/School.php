<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'app_name',
        'logo_path',
        'login_image_path',
        'nama_sekolah',
        'npsn',
        'alamat',
        'kota',
        'pemerintah_daerah',
        'kepala_sekolah',
        'nip_kepsek',
        'tahun_ajaran',
        'semester',
        'jam_masuk',
        'jam_pulang',
        'timezone',
        'wa_template',
        'aktif',
        'platform',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'platform' => 'boolean',
    ];

    public static function timezoneOptions(): array
    {
        return [
            'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
            'Asia/Makassar' => 'WITA (Asia/Makassar)',
            'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
            'UTC' => 'UTC',
        ];
    }

    public function getZonaWaktuAttribute(): string
    {
        $tz = $this->timezone ?: config('app.timezone', 'UTC');

        return match ($tz) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar', 'Asia/Balikpapan' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            'UTC' => 'UTC',
            default => $tz,
        };
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'http://') || str_starts_with($this->logo_path, 'https://') || str_starts_with($this->logo_path, '/')) {
            return $this->logo_path;
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }

    public function getLoginImageUrlAttribute(): ?string
    {
        if (! $this->login_image_path) {
            return null;
        }

        if (str_starts_with($this->login_image_path, 'http://') || str_starts_with($this->login_image_path, 'https://') || str_starts_with($this->login_image_path, '/')) {
            return $this->login_image_path;
        }

        return asset('storage/' . ltrim($this->login_image_path, '/'));
    }

    public static function defaultSchool(): self
    {
        return static::where('platform', false)->orderBy('id')->firstOrFail();
    }

    public static function defaultId(): int
    {
        return (int) static::defaultSchool()->id;
    }

    public function users()
    {
        return $this->hasMany(SihadirUser::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
