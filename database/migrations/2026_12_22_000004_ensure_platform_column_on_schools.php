<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cadangan: pastikan kolom platform ada jika migrasi lama dimodifikasi.
        if (! Schema::hasColumn('schools', 'platform')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->boolean('platform')->default(false)->after('aktif');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('schools', 'platform')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('platform');
            });
        }
    }
};
