<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom tanggal_jatuh_tempo dan tanggal_pelunasan pada tabel pembelian,
     * serta menjadikan kolom metode_pembayaran nullable agar faktur belum lunas tidak
     * menyimpan metode pembayaran palsu.
     */
    public function up(): void
    {
        Schema::table('pembelian', function (Blueprint $table) {
            $table->date('tanggal_jatuh_tempo')->nullable()->after('status_pembayaran')->index();
            $table->date('tanggal_pelunasan')->nullable()->after('tanggal_jatuh_tempo');
            $table->string('metode_pembayaran', 20)->nullable()->default(null)->change();
        });
    }

    /**
     * Mengembalikan perubahan skema tabel pembelian.
     */
    public function down(): void
    {
        Schema::table('pembelian', function (Blueprint $table) {
            if (Schema::hasColumn('pembelian', 'tanggal_pelunasan')) {
                $table->dropColumn('tanggal_pelunasan');
            }
            if (Schema::hasColumn('pembelian', 'tanggal_jatuh_tempo')) {
                $table->dropColumn('tanggal_jatuh_tempo');
            }
        });
    }
};
