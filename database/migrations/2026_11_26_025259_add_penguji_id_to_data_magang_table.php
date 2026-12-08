<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_magang', function (Blueprint $table) {
            $table->foreignId('penguji_id')->nullable()->after('pembimbing_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('data_magang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penguji_id');
        });
    }
};
