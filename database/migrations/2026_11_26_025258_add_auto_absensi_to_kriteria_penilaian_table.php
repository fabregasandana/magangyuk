<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kriteria_penilaian', function (Blueprint $table) {
            $table->boolean('auto_absensi')->default(false)->after('bobot');
        });
    }

    public function down(): void
    {
        Schema::table('kriteria_penilaian', function (Blueprint $table) {
            $table->dropColumn('auto_absensi');
        });
    }
};
