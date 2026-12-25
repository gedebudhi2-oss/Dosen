<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class SihadirUser extends Authenticatable
{
    use HasFactory, Notifiable, BelongsToSchool;

    protected $table = 'sihadir_users';

    protected $fillable = [
        'school_id',
        'nip',
        'nama',
        'username',
        'password',
        'role',
        'kelas_ampuan',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isOperator(): bool
    {
        return $this->role === 'OPERATOR';
    }

    public function isGuru(): bool
    {
        return $this->role === 'GURU';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPER_ADMIN';
    }

    public function attendancesRecorded()
    {
        return $this->hasMany(Attendance::class, 'recorded_by');
    }

    /**
     * Kelas yang boleh diakses user ini.
     * OPERATOR/ALL/kosong => null (artinya semua kelas).
     * Mendukung multi-kelas (disimpan dipisah koma), contoh: "1A,1B" atau "1,2".
     */
    public function allowedKelasList(): ?array
    {
        if ($this->isOperator() || $this->isSuperAdmin() || empty($this->kelas_ampuan)) {
            return null;
        }

        $items = array_values(array_filter(array_map('trim', explode(',', (string) $this->kelas_ampuan))));
        if (empty($items) || in_array('ALL', $items, true)) {
            return null;
        }

        return $items;
    }

    /**
     * Untuk kompatibilitas lama.
     * - null  => semua kelas
     * - string => hanya 1 kelas (kunci pilihan)
     * Jika multi-kelas, return null agar UI bisa memilih dari daftar kelas yang diizinkan.
     */
    public function allowedKelas(): ?string
    {
        $list = $this->allowedKelasList();
        if ($list === null) return null;
        return count($list) === 1 ? $list[0] : null;
    }

    public function canAccessKelas(?string $kelas): bool
    {
        $allowed = $this->allowedKelasList();
        return $allowed === null || $kelas === null || in_array((string) $kelas, $allowed, true);
    }

    public function kelasAmpuanList(): array
    {
        if (empty($this->kelas_ampuan)) return [];
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->kelas_ampuan))));
    }
}
