<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_obat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat')->cascadeOnDelete();
            $table->string('nomor_batch', 100);
            $table->date('tanggal_kedaluwarsa')->index();
            $table->integer('stok')->default(0);
            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['obat_id', 'nomor_batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_obat');
    }
};
