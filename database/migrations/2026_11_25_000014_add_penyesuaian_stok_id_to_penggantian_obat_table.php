<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penggantian_obat', function (Blueprint $table) {
            $table->foreignId('penyesuaian_stok_id')
                ->nullable()
                ->after('nomor_penggantian')
                ->constrained('penyesuaian_stok')
                ->nullOnDelete();

            $table->index('penyesuaian_stok_id');
        });
    }

    public function down(): void
    {
        Schema::table('penggantian_obat', function (Blueprint $table) {
            $table->dropForeign(['penyesuaian_stok_id']);
            $table->dropColumn('penyesuaian_stok_id');
        });
    }
};
