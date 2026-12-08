<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penilaian kini hanya sekali di akhir magang (nilai akhir):
     *  - hapus seluruh penilaian mingguan/bulanan beserta detailnya;
     *  - kolom pembimbing_id menjadi penilai_id (penilaian diberikan penguji);
     *  - default jenis menjadi 'akhir' dan satu peserta hanya boleh punya
     *    satu penilaian per jenis+periode.
     */
    public function up(): void
    {
        DB::table('penilaian')->whereIn('jenis', ['mingguan', 'bulanan'])->delete();

        // Nilai lama berlabel "final" dinormalkan menjadi satu jenis+periode.
        DB::table('penilaian')->where('jenis', 'akhir')
            ->update(['periode_key' => 'akhir', 'periode_label' => 'Penilaian Akhir']);

        Schema::table('penilaian', function (Blueprint $table) {
            $table->renameColumn('pembimbing_id', 'penilai_id');
        });

        Schema::table('penilaian', function (Blueprint $table) {
            $table->string('jenis', 20)->default('akhir')->change();
            $table->unique(['peserta_id', 'jenis'], 'penilaian_peserta_jenis_unique');
        });
    }

    public function down(): void
    {
        Schema::table('penilaian', function (Blueprint $table) {
            $table->dropUnique('penilaian_peserta_jenis_unique');
            $table->string('jenis', 20)->default('mingguan')->change();
        });

        Schema::table('penilaian', function (Blueprint $table) {
            $table->renameColumn('penilai_id', 'pembimbing_id');
        });
    }
};
