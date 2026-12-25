<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE sihadir_users MODIFY role ENUM('OPERATOR','GURU','SUPER_ADMIN') NOT NULL");
        }

        // Untuk sqlite (testing), enum disimpan sebagai text sehingga tidak perlu alter.
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE sihadir_users MODIFY role ENUM('OPERATOR','GURU') NOT NULL");
        }
    }
};
