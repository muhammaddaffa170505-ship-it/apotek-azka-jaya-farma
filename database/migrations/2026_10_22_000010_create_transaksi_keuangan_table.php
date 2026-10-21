<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_keuangan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 100)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('jenis', ['pemasukan', 'pengeluaran']);
            $table->string('kategori', 100); 
            // 'penjualan_obat', 'pembelian_obat', 'listrik_air', 'sewa_tempat', 'operasional', 'pendapatan_lain', 'lain_lain'
            $table->decimal('nominal', 14, 2);
            $table->date('tanggal')->index();
            $table->enum('metode_pembayaran', ['tunai', 'transfer'])->default('tunai');
            $table->string('referensi_tipe', 50)->nullable(); // 'penjualan', 'pembelian', 'manual'
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->text('keterangan');
            $table->timestamps();

            $table->index(['jenis', 'tanggal']);
            $table->index(['referensi_tipe', 'referensi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_keuangan');
    }
};
