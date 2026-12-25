<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\SihadirUser;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Identitas Sekolah
        SchoolSetting::updateOrCreate(['id' => 1], [
            'app_name' => env('APP_NAME', 'SICAKRA'),
            'nama_sekolah' => env('SCHOOL_NAME', 'Nama Sekolah'),
            'npsn' => env('SCHOOL_NPSN', '-'),
            'alamat' => env('SCHOOL_ADDRESS', '-'),
            'kota' => env('SCHOOL_CITY', 'Mataram'),
            'pemerintah_daerah' => env('SCHOOL_GOVERNMENT', 'Pemerintah Kota Mataram'),
            'kepala_sekolah' => env('SCHOOL_HEADMASTER', '-'),
            'nip_kepsek' => env('SCHOOL_HEADMASTER_NIP', '-'),
            'tahun_ajaran' => date('Y') . '/' . (date('Y') + 1),
            'semester' => 'Semester 1',
            'jam_masuk' => '07:30:00',
            'jam_pulang' => '12:00:00',
            'timezone' => env('APP_TIMEZONE', 'Asia/Makassar'),
            'wa_template' => "Yth. Bapak/Ibu {nama_ortu}, wali dari {nama_siswa} (Kelas {kelas}).\n\nKami informasikan bahwa putra/putri Bapak/Ibu pada {tanggal} tercatat *{status}* pukul {jam} di {nama_sekolah}.\n\nCatatan: {catatan}\n\nTerima kasih atas perhatian dan kerja samanya.\n— {nama_sekolah}",
        ]);

        // Sekolah default (dibuat migrasi Fase 1; fallback untuk seed manual).
        $school = School::where('platform', false)->orderBy('id')->first();
        if (! $school) {
            $school = School::create([
                'kode' => 'sekolah-utama',
                'app_name' => env('APP_NAME', 'SICAKRA'),
                'nama_sekolah' => env('SCHOOL_NAME', 'Nama Sekolah'),
                'timezone' => env('APP_TIMEZONE', 'Asia/Makassar'),
                'platform' => false,
            ]);
        }

        // Akun Operator
        SihadirUser::updateOrCreate(
            ['school_id' => $school->id, 'username' => 'operator'],
            [
                'nip' => 'OP-36001',
                'nama' => 'Operator Sekolah',
                'password' => Hash::make('admin36'),
                'role' => 'OPERATOR',
                'kelas_ampuan' => 'ALL',
            ]
        );

        // Akun Guru Kelas
        SihadirUser::updateOrCreate(
            ['school_id' => $school->id, 'username' => 'guru1'],
            [
                'nip' => '198501012010011001',
                'nama' => 'Ibu Siti Aminah, S.Pd.',
                'password' => Hash::make('123456'),
                'role' => 'GURU',
                'kelas_ampuan' => '1',
            ]
        );

        SihadirUser::updateOrCreate(
            ['school_id' => $school->id, 'username' => 'guru2'],
            [
                'nip' => '198702022011012002',
                'nama' => 'Bapak Made Wirawan, S.Pd.',
                'password' => Hash::make('123456'),
                'role' => 'GURU',
                'kelas_ampuan' => '2',
            ]
        );

        // Contoh Siswa
        $students = [
            ['nisn' => '3601001', 'nama' => 'Aulia Rahmawati',    'kelas' => '1', 'jk' => 'P', 'nama_ortu' => 'Ibu Rahma',  'no_wa_ortu' => '081234567001'],
            ['nisn' => '3601002', 'nama' => 'Bima Saputra',       'kelas' => '1', 'jk' => 'L', 'nama_ortu' => 'Bapak Agus', 'no_wa_ortu' => '081234567002'],
            ['nisn' => '3601003', 'nama' => 'Citra Lestari',      'kelas' => '1', 'jk' => 'P', 'nama_ortu' => 'Ibu Lestari','no_wa_ortu' => '081234567003'],
            ['nisn' => '3601004', 'nama' => 'Dewi Anggraini',     'kelas' => '1', 'jk' => 'P', 'nama_ortu' => 'Bapak Dewa', 'no_wa_ortu' => '081234567004'],
            ['nisn' => '3601005', 'nama' => 'Eka Pratama',        'kelas' => '1', 'jk' => 'L', 'nama_ortu' => 'Ibu Eka',    'no_wa_ortu' => '081234567005'],
            ['nisn' => '3602001', 'nama' => 'Fajar Ramadhan',     'kelas' => '2', 'jk' => 'L', 'nama_ortu' => 'Bapak Ramli','no_wa_ortu' => '081234567006'],
            ['nisn' => '3602002', 'nama' => 'Gita Nuraini',       'kelas' => '2', 'jk' => 'P', 'nama_ortu' => 'Ibu Nur',    'no_wa_ortu' => '081234567007'],
            ['nisn' => '3602003', 'nama' => 'Hadi Kurniawan',     'kelas' => '2', 'jk' => 'L', 'nama_ortu' => 'Bapak Kurnia','no_wa_ortu'=> '081234567008'],
            ['nisn' => '3602004', 'nama' => 'Indah Permata',      'kelas' => '2', 'jk' => 'P', 'nama_ortu' => 'Ibu Permata','no_wa_ortu' => '081234567009'],
            ['nisn' => '3602005', 'nama' => 'Joko Santoso',       'kelas' => '2', 'jk' => 'L', 'nama_ortu' => 'Bapak Santo','no_wa_ortu' => '081234567010'],
        ];

        foreach ($students as $s) {
            Student::updateOrCreate(
                ['school_id' => $school->id, 'nisn' => $s['nisn']],
                $s
            );
        }

        // Contoh catatan kehadiran (beberapa hari terakhir)
        $operator = SihadirUser::where('school_id', $school->id)->where('username', 'operator')->first();
        $today = Carbon::today(SchoolSetting::timezone());
        $sampleDays = [
            $today->copy()->subDays(2),
            $today->copy()->subDays(1),
            $today->copy(),
        ];

        $allStudents = Student::where('school_id', $school->id)->get();
        foreach ($sampleDays as $day) {
            foreach ($allStudents as $idx => $student) {
                // variasi status contoh
                $status = 'H';
                $catatan = null;
                if ($day->isSameDay($today->copy()->subDays(1)) && $idx === 2) { $status = 'S'; $catatan = 'Demam'; }
                if ($day->isSameDay($today->copy()->subDays(2)) && $idx === 7) { $status = 'I'; $catatan = 'Acara keluarga'; }
                if ($day->isSameDay($today->copy()) && $idx === 4) { $status = 'A'; $catatan = 'Tanpa keterangan'; }

                $jamDatang = in_array($status, ['H','S','I']) ? '07:15:00' : null;
                $jamPulang = ($status === 'H' && !$day->isSameDay($today)) ? '12:05:00' : null;

                // untuk hari ini, beberapa belum absen (biar dashboard terlihat)
                if ($day->isSameDay($today) && $idx >= 7) {
                    continue;
                }

                Attendance::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => $student->id,
                        'tanggal' => $day->toDateString(),
                    ],
                    [
                        'status' => $status,
                        'jam_datang' => $jamDatang,
                        'jam_pulang' => $jamPulang,
                        'catatan' => $catatan,
                        'recorded_by' => $operator?->id,
                    ]
                );
            }
        }
    }
}
