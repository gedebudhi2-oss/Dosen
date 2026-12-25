<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('schools', 'login_image_path')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->string('login_image_path')->nullable()->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('schools', 'login_image_path')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('login_image_path');
            });
        }
    }
};
