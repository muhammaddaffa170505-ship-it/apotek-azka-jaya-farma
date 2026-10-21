<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_invoice', 100)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('tanggal_penjualan')->index();
            $table->string('nama_pelanggan')->default('Pelanggan Umum');
            $table->decimal('total_harga', 14, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total_bayar', 14, 2);
            $table->decimal('jumlah_diterima', 14, 2);
            $table->decimal('kembalian', 14, 2)->default(0);
            $table->enum('metode_pembayaran', ['tunai', 'transfer', 'qris'])->default('tunai');
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan');
    }
};
