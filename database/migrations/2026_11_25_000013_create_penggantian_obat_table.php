<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggantian_obat', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penggantian', 50)->unique();
            $table->foreignId('obat_id')->constrained('obat')->cascadeOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('batch_rusak_id')->nullable()->constrained('batch_obat')->nullOnDelete();
            $table->date('tanggal_penggantian')->index();
            $table->integer('jumlah_rusak')->default(0);
            $table->boolean('kurangi_stok_rusak')->default(true);
            $table->string('nomor_faktur_asal', 100)->nullable();
            $table->foreignId('batch_pengganti_id')->nullable()->constrained('batch_obat')->nullOnDelete();
            $table->string('nomor_batch_pengganti', 100);
            $table->date('tanggal_kedaluwarsa_pengganti');
            $table->integer('jumlah_pengganti');
            $table->string('alasan', 255);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['selesai'])->default('selesai');
            $table->timestamps();

            $table->index(['obat_id', 'tanggal_penggantian']);
            $table->index(['pemasok_id', 'tanggal_penggantian']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggantian_obat');
    }
};
