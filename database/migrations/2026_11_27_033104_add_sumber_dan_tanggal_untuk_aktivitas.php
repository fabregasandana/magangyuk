<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menandai asal data aktivitas dan menyiapkan tempat untuk laporan harian.
 *
 * - `sumber` pada absensi & laporan: 'dummy' (seeder demo), 'aplikasi' /
 *   'website_laporan' (nanti, saat aplikasi eksternal mengirim data), atau
 *   'manual'. Sekali perintah truncate-by-sumber bisa dipakai untuk reset
 *   data latihan sebelum menerima data asli.
 * - `tanggal` pada laporan: laporan harian (tipe 'harian') butuh tanggal
 *   aktivitas; laporan mingguan/akhir tetap memakai minggu_ke.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->string('sumber', 20)->default('dummy')->after('status');
        });

        Schema::table('laporan', function (Blueprint $table) {
            $table->string('sumber', 20)->default('dummy')->after('status');
            $table->date('tanggal')->nullable()->after('minggu_ke');
        });
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });

        Schema::table('laporan', function (Blueprint $table) {
            $table->dropColumn(['sumber', 'tanggal']);
        });
    }
};
