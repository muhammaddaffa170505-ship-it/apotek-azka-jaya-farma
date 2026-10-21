<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat')->restrictOnDelete();
            $table->foreignId('batch_obat_id')->nullable()->constrained('batch_obat')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('jenis_mutasi', [
                'masuk',        // Penambahan stok manual
                'keluar',       // Pengurangan stok manual
                'penjualan',    // Pengurangan via kasir
                'pembelian',    // Penambahan via pembelian
                'penyesuaian',  // Penyesuaian stok opname
                'kedaluwarsa',  // Pemusnahan / karantina obat ED
                'rusak'         // Obat rusak
            ]);
            $table->integer('jumlah'); // Nilai perubahan kuantitas
            $table->integer('stok_sebelum');
            $table->integer('stok_sesudah');
            $table->string('referensi_tipe', 50)->nullable(); // 'penjualan', 'pembelian', 'manual'
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['obat_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
