<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ubah skala nilai kriteria penilaian dari 0–5 menjadi 0–100.
 * Nilai lama dikalikan 20 sehingga skor berbobot (total_skor) tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penilaian_detail')) {
            return;
        }

        DB::table('penilaian_detail')->update([
            'nilai' => DB::raw('nilai * 20'),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('penilaian_detail')) {
            return;
        }

        DB::table('penilaian_detail')->update([
            'nilai' => DB::raw('nilai / 20'),
        ]);
    }
};
