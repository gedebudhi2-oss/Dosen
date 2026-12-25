<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'nisn',
        'nama',
        'kelas',
        'jk',
        'nama_ortu',
        'no_wa_ortu',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceForDate($date)
    {
        return $this->hasOne(Attendance::class)->whereDate('tanggal', $date);
    }

    /**
     * Normalisasi nomor WA ke format 62...
     */
    public function getWaNumberAttribute(): ?string
    {
        $no = preg_replace('/\D+/', '', (string) $this->no_wa_ortu);
        if ($no === '') return null;
        if (str_starts_with($no, '0')) {
            $no = '62' . substr($no, 1);
        } elseif (str_starts_with($no, '8')) {
            $no = '62' . $no;
        } elseif (!str_starts_with($no, '62')) {
            $no = '62' . $no;
        }
        return $no;
    }
}
