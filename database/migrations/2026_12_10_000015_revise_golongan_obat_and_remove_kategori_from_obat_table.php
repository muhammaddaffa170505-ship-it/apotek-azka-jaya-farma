<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memperbarui kolom golongan_obat ke 8 klasifikasi baru dan menghapus kolom kategori_id pada tabel obat
     * secara aman tanpa menghapus data master obat maupun riwayat transaksi.
     */
    public function up(): void
    {
        // 1. Perluas panjang kolom golongan_obat terlebih dahulu agar menampung label baru
        Schema::table('obat', function (Blueprint $table) {
            $table->string('golongan_obat', 100)->default('Obat Bebas (Lingkaran Hijau)')->change();
        });

        // 2. Migrasikan nilai golongan_obat lama ke 8 pilihan baru secara aman
        $mapping = [
            'Bebas' => 'Obat Bebas (Lingkaran Hijau)',
            'Bebas Terbatas' => 'Obat Bebas Terbatas (Lingkaran Biru)',
            'Keras' => 'Obat Keras (Lingkaran Merah / K)',
            'Alkes' => 'Alat Kesehatan & Medis',
            'Herbal' => 'Lainnya',
        ];

        foreach ($mapping as $old => $new) {
            DB::table('obat')
                ->where('golongan_obat', $old)
                ->update(['golongan_obat' => $new]);
        }

        $validGolongans = [
            'Obat Bebas (Lingkaran Hijau)',
            'Obat Bebas Terbatas (Lingkaran Biru)',
            'Obat Keras (Lingkaran Merah / K)',
            'Obat Medis Siap Pakai',
            'Obat yang Disimpan di Kulkas',
            'Obat Racikan',
            'Alat Kesehatan & Medis',
            'Lainnya',
        ];

        DB::table('obat')
            ->whereNotIn('golongan_obat', $validGolongans)
            ->update(['golongan_obat' => 'Lainnya']);

        // 3. Hapus foreign key dan kolom kategori_id dari tabel obat (tanpa menghapus data obat)
        if (Schema::hasColumn('obat', 'kategori_id')) {
            Schema::table('obat', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kategori_id');
            });
        }
    }

    /**
     * Mengembalikan kolom kategori_id (nullable) dan nilai golongan_obat sebelumnya jika di-rollback.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('obat', 'kategori_id') && Schema::hasTable('kategori_obat')) {
            Schema::table('obat', function (Blueprint $table) {
                $table->foreignId('kategori_id')
                    ->nullable()
                    ->after('kode_obat')
                    ->constrained('kategori_obat')
                    ->nullOnDelete();
            });
        }

        $reverseMapping = [
            'Obat Bebas (Lingkaran Hijau)' => 'Bebas',
            'Obat Bebas Terbatas (Lingkaran Biru)' => 'Bebas Terbatas',
            'Obat Keras (Lingkaran Merah / K)' => 'Keras',
            'Alat Kesehatan & Medis' => 'Alkes',
        ];

        foreach ($reverseMapping as $new => $old) {
            DB::table('obat')
                ->where('golongan_obat', $new)
                ->update(['golongan_obat' => $old]);
        }

        Schema::table('obat', function (Blueprint $table) {
            $table->string('golongan_obat', 50)->default('Bebas')->change();
        });
    }
};
