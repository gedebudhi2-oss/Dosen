<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('app_name', 80)->default('SICAKRA')->after('nama_sekolah');
            $table->string('kota', 100)->default('Mataram')->after('alamat');
            $table->string('pemerintah_daerah', 150)->default('Pemerintah Kota Mataram')->after('kota');
            $table->string('timezone', 50)->default('Asia/Makassar')->after('semester');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn(['app_name', 'kota', 'pemerintah_daerah', 'timezone']);
        });
    }
};
