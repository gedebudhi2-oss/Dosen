<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'app_name',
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
    ];

    /**
     * Zona waktu yang dipakai seluruh perhitungan tanggal/jam absensi.
     */
    public static function timezone(): string
    {
        $current = static::current();
        $tz = $current->timezone ?: config('app.timezone', 'UTC');

        return in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : config('app.timezone', 'UTC');
    }

    /**
     * Label singkat zona waktu untuk tampilan (WIB/WITA/WIT/UTC).
     */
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

    public static function timezoneOptions(): array
    {
        return [
            'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
            'Asia/Makassar' => 'WITA (Asia/Makassar)',
            'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
            'UTC' => 'UTC',
        ];
    }

    public static function current(): self
    {
        return static::first() ?? new self([
            'app_name' => config('app.name', 'Aplikasi Absensi'),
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
            'wa_template' => "Yth. Bapak/Ibu {nama_ortu}, wali dari {nama_siswa} ({kelas}).\n\nKami informasikan bahwa putra/putri Bapak/Ibu hari ini ({tanggal}) tercatat *{status}* pada pukul {jam} di {nama_sekolah}. Catatan: {catatan}. Terima kasih.",
        ]);
    }
}
