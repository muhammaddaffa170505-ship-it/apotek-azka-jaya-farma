<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_obat', 50)->unique();
            $table->foreignId('kategori_id')->constrained('kategori_obat')->restrictOnDelete();
            $table->string('nama_obat');
            $table->string('satuan', 50); // Tablet, Strip, Botol, Tube, Box, Kapsul, dll.
            $table->string('golongan_obat', 50)->default('Bebas'); // Bebas, Bebas Terbatas, Keras, Herbal, Alkes
            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2)->default(0);
            $table->integer('stok_minimum')->default(10);
            $table->integer('total_stok')->default(0);
            $table->string('lokasi_rak', 50)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('nama_obat');
            $table->index('kode_obat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat');
    }
};
