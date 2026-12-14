<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian_stok', function (Blueprint $table) {
            $table->id();
            $table->string('kode_opname', 50)->unique();
            $table->foreignId('obat_id')->constrained('obat')->restrictOnDelete();
            $table->foreignId('batch_obat_id')->constrained('batch_obat')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_opname')->index();
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih');
            $table->enum('jenis_penyesuaian', ['opname', 'rusak', 'kedaluwarsa', 'hilang', 'lainnya'])->default('opname');
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan_persetujuan')->nullable();
            $table->timestamps();

            $table->index(['obat_id', 'tanggal_opname']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_stok');
    }
};
