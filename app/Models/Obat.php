<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Obat extends Model
{
    use HasFactory;

    public const GOLONGAN_OPTIONS = [
        'Obat Bebas (Lingkaran Hijau)',
        'Obat Bebas Terbatas (Lingkaran Biru)',
        'Obat Keras (Lingkaran Merah / K)',
        'Obat Medis Siap Pakai',
        'Obat yang Disimpan di Kulkas',
        'Obat Racikan',
        'Alat Kesehatan & Medis',
        'Lainnya',
    ];

    protected $table = 'obat';

    protected $fillable = [
        'kode_obat',
        'nama_obat',
        'satuan',
        'golongan_obat',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'total_stok',
        'lokasi_rak',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok_minimum' => 'integer',
            'total_stok' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Menormalkan nilai golongan obat lama ke pilihan golongan terbaru secara konsisten.
     */
    public static function normalizeGolongan(?string $value): string
    {
        if (in_array($value, self::GOLONGAN_OPTIONS, true)) {
            return $value;
        }

        return match ($value) {
            'Bebas' => 'Obat Bebas (Lingkaran Hijau)',
            'Bebas Terbatas' => 'Obat Bebas Terbatas (Lingkaran Biru)',
            'Keras' => 'Obat Keras (Lingkaran Merah / K)',
            'Alkes' => 'Alat Kesehatan & Medis',
            'Herbal' => 'Lainnya',
            default => 'Lainnya',
        };
    }

    /**
     * Mengembalikan kelas badge Bootstrap 5 sesuai klasifikasi golongan obat.
     */
    public static function golonganBadgeClass(?string $golongan): string
    {
        return match (self::normalizeGolongan($golongan)) {
            'Obat Bebas (Lingkaran Hijau)' => 'bg-success-subtle text-success border border-success-subtle',
            'Obat Bebas Terbatas (Lingkaran Biru)' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Obat Keras (Lingkaran Merah / K)' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Obat Medis Siap Pakai' => 'bg-teal-subtle text-dark bg-light border',
            'Obat yang Disimpan di Kulkas' => 'bg-info-subtle text-info border border-info-subtle',
            'Obat Racikan' => 'bg-warning-subtle text-dark border border-warning-subtle',
            'Alat Kesehatan & Medis' => 'bg-secondary-subtle text-dark border',
            default => 'bg-light text-secondary border',
        };
    }

    /**
     * Menghasilkan kode obat unik berikutnya dengan format OBT-XXXX.
     */
    public static function generateNextKode(): string
    {
        $maxId = (int) self::max('id');
        $nextNumber = $maxId + 1;

        do {
            $nextKode = 'OBT-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (self::where('kode_obat', $nextKode)->exists());

        return $nextKode;
    }

    public function batches(): HasMany
    {
        return $this->hasMany(BatchObat::class, 'obat_id');
    }

    /**
     * Mengambil batch yang masih memiliki stok, diurutkan berdasarkan FEFO (First Expired First Out)
     */
    public function activeBatches(): HasMany
    {
        return $this->hasMany(BatchObat::class, 'obat_id')
            ->where('stok', '>', 0)
            ->orderBy('tanggal_kedaluwarsa', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Mengambil batch layak jual (stok > 0 dan belum kedaluwarsa), diurutkan berdasarkan FEFO
     */
    public function usableBatches(): HasMany
    {
        return $this->hasMany(BatchObat::class, 'obat_id')
            ->where('stok', '>', 0)
            ->whereDate('tanggal_kedaluwarsa', '>', now()->toDateString())
            ->orderBy('tanggal_kedaluwarsa', 'asc')
            ->orderBy('id', 'asc');
    }

    public function penyesuaianStoks(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'obat_id');
    }

    public function mutasiStoks(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'obat_id');
    }

    public function detailPenjualans(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'obat_id');
    }

    public function detailPembelians(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'obat_id');
    }

    public function penggantianObats(): HasMany
    {
        return $this->hasMany(PenggantianObat::class, 'obat_id');
    }

    public function isStokMenipis(): bool
    {
        return $this->total_stok <= $this->stok_minimum;
    }

    public function stokLayakJual(): int
    {
        return (int) $this->usableBatches()->sum('stok');
    }

    public function stokKedaluwarsa(): int
    {
        return (int) $this->batches()
            ->where('stok', '>', 0)
            ->whereDate('tanggal_kedaluwarsa', '<=', now()->toDateString())
            ->sum('stok');
    }

    public function recalculateTotalStok(): int
    {
        $total = (int) $this->batches()->sum('stok');
        $this->update(['total_stok' => $total]);
        return $total;
    }

    /**
     * Memeriksa stok dan seluruh relasi transaksi/riwayat operasional sebelum penghapusan obat.
     *
     * @return array{
     *     has_stock: bool,
     *     stok_tersedia: int,
     *     has_history: bool,
     *     reasons: list<string>,
     *     can_force_delete: bool
     * }
     */
    public function analyzeDeletionDependencies(): array
    {
        $batchStokTotal = (int) $this->batches()->sum('stok');
        $hasBatchStock = $this->batches()->where('stok', '>', 0)->exists();
        $stokTersedia = max((int) $this->total_stok, $batchStokTotal);
        $hasStock = ((int) $this->total_stok > 0) || $hasBatchStock;

        $reasons = [];

        if ($this->detailPenjualans()->exists()) {
            $reasons[] = 'riwayat transaksi penjualan';
        }
        if ($this->detailPembelians()->exists()) {
            $reasons[] = 'riwayat penerimaan obat';
        }
        if ($this->mutasiStoks()->exists()) {
            $reasons[] = 'riwayat mutasi stok';
        }
        if ($this->penyesuaianStoks()->exists()) {
            $reasons[] = 'riwayat penyesuaian stok (opname)';
        }
        if ($this->penggantianObats()->exists()) {
            $reasons[] = 'riwayat penggantian barang pemasok';
        }
        if ($this->batches()->exists()) {
            $reasons[] = 'data batch obat';
        }

        $hasHistory = !empty($reasons);

        return [
            'has_stock' => $hasStock,
            'stok_tersedia' => $stokTersedia,
            'has_history' => $hasHistory,
            'reasons' => $reasons,
            'can_force_delete' => !$hasStock && !$hasHistory,
        ];
    }
}
