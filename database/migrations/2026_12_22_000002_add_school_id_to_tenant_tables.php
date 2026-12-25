<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schoolId = DB::table('schools')
            ->where('platform', false)
            ->orderBy('id')
            ->value('id');

        if (! $schoolId) {
            throw new RuntimeException('Tidak ada sekolah default untuk backfill school_id.');
        }

        // 1) Tambah kolom nullable + index pendukung.
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('school_id')->after('id')->nullable();
            $table->index(['school_id', 'kelas']);
        });

        Schema::table('sihadir_users', function (Blueprint $table) {
            $table->foreignId('school_id')->after('id')->nullable();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('school_id')->after('student_id')->nullable();
            $table->index(['school_id', 'tanggal']);
            $table->index(['school_id', 'student_id', 'tanggal']);
        });

        // 2) Backfill semua data lama ke sekolah default.
        DB::table('students')->whereNull('school_id')->update(['school_id' => $schoolId]);
        DB::table('sihadir_users')->whereNull('school_id')->update(['school_id' => $schoolId]);
        DB::table('attendances')->whereNull('school_id')->update(['school_id' => $schoolId]);

        // Pastikan school_id absensi mengikuti siswa yang bersangkutan.
        DB::table('attendances')->orderBy('id')->chunk(100, function ($rows) {
            foreach ($rows as $row) {
                $studentSchoolId = DB::table('students')->where('id', $row->student_id)->value('school_id');
                if ($studentSchoolId && (int) $studentSchoolId !== (int) $row->school_id) {
                    DB::table('attendances')->where('id', $row->id)->update(['school_id' => $studentSchoolId]);
                }
            }
        });

        foreach (['students', 'sihadir_users', 'attendances'] as $table) {
            if (DB::table($table)->whereNull('school_id')->exists()) {
                throw new RuntimeException("Backfill school_id gagal pada tabel {$table}.");
            }
        }

        // 3) Ganti unique global dengan unique per sekolah, lalu NOT NULL + FK.
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['nisn']);
            $table->unique(['school_id', 'nisn']);
            $table->foreignId('school_id')->nullable(false)->change();
            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
        });

        Schema::table('sihadir_users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['nip']);
            $table->unique(['school_id', 'username']);
            $table->unique(['school_id', 'nip']);
            $table->foreignId('school_id')->nullable(false)->change();
            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable(false)->change();
            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'tanggal']);
            $table->dropIndex(['school_id', 'student_id', 'tanggal']);
            $table->dropColumn('school_id');
        });

        Schema::table('sihadir_users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropUnique(['school_id', 'username']);
            $table->dropUnique(['school_id', 'nip']);
            $table->unique('username');
            $table->unique('nip');
            $table->dropColumn('school_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropUnique(['school_id', 'nisn']);
            $table->dropIndex(['school_id', 'kelas']);
            $table->unique('nisn');
            $table->dropColumn('school_id');
        });
    }
};
