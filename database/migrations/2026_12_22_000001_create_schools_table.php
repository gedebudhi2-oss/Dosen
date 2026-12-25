<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('app_name', 80)->default('SICAKRA');
            $table->string('nama_sekolah');
            $table->string('npsn')->nullable();
            $table->text('alamat')->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('pemerintah_daerah', 150)->nullable();
            $table->string('kepala_sekolah')->nullable();
            $table->string('nip_kepsek')->nullable();
            $table->string('tahun_ajaran')->nullable();
            $table->string('semester')->default('Semester 1');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->string('timezone', 50)->default('UTC');
            $table->text('wa_template')->nullable();
            $table->boolean('aktif')->default(true);
            $table->boolean('platform')->default(false);
            $table->timestamps();
        });

        // Tenant khusus untuk SUPER_ADMIN (dipakai di fase berikutnya).
        if (! DB::table('schools')->where('kode', 'pusat')->exists()) {
            DB::table('schools')->insert([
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

        // Satu sekolah default hasil konversi school_settings lama.
        $setting = DB::table('school_settings')->first();
        $namaSekolah = $setting->nama_sekolah ?? env('SCHOOL_NAME', 'Nama Sekolah');
        $kode = Str::slug((string) $namaSekolah) ?: 'sekolah-utama';
        if (in_array($kode, ['pusat', 'www', 'app', 'admin'], true)) {
            $kode .= '-sekolah';
        }
        if (DB::table('schools')->where('kode', $kode)->exists()) {
            $kode .= '-' . ($setting->npsn ?? uniqid());
        }

        DB::table('schools')->insert([
            'kode' => $kode,
            'app_name' => $setting->app_name ?? config('app.name', 'SICAKRA'),
            'nama_sekolah' => $namaSekolah,
            'npsn' => $setting->npsn ?? env('SCHOOL_NPSN', '-'),
            'alamat' => $setting->alamat ?? env('SCHOOL_ADDRESS', '-'),
            'kota' => $setting->kota ?? env('SCHOOL_CITY', 'Mataram'),
            'pemerintah_daerah' => $setting->pemerintah_daerah ?? env('SCHOOL_GOVERNMENT', 'Pemerintah Kota Mataram'),
            'kepala_sekolah' => $setting->kepala_sekolah ?? env('SCHOOL_HEADMASTER', '-'),
            'nip_kepsek' => $setting->nip_kepsek ?? env('SCHOOL_HEADMASTER_NIP', '-'),
            'tahun_ajaran' => $setting->tahun_ajaran ?? (date('Y') . '/' . (date('Y') + 1)),
            'semester' => $setting->semester ?? 'Semester 1',
            'jam_masuk' => $setting->jam_masuk ?? '07:30:00',
            'jam_pulang' => $setting->jam_pulang ?? '12:00:00',
            'timezone' => $setting->timezone ?? config('app.timezone', 'UTC'),
            'wa_template' => $setting?->wa_template,
            'aktif' => true,
            'platform' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
