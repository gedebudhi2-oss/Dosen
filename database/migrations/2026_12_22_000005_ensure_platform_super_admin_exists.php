<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schools') || ! Schema::hasTable('sihadir_users')) {
            return;
        }

        $platformId = DB::table('schools')->where('kode', 'pusat')->value('id');
        if (! $platformId) {
            $platformId = DB::table('schools')->insertGetId([
                'kode' => 'pusat',
                'app_name' => config('app.name', 'SICAKRA'),
                'nama_sekolah' => 'Pusat',
                'timezone' => config('app.timezone', 'UTC'),
                'aktif' => true,
                'platform' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $hasSuperAdmin = DB::table('sihadir_users')->where('role', 'SUPER_ADMIN')->exists();
        if (! $hasSuperAdmin) {
            $username = env('SUPERADMIN_USERNAME', 'superadmin');
            $password = env('SUPERADMIN_PASSWORD', 'superadmin123');
            DB::table('sihadir_users')->insert([
                'school_id' => $platformId,
                'nip' => null,
                'nama' => 'Super Admin Pusat',
                'username' => $username,
                'password' => Hash::make($password),
                'role' => 'SUPER_ADMIN',
                'kelas_ampuan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak menghapus data akun/platform secara otomatis.
    }
};
