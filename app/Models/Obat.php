<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Obat extends Model
{
    use HasFactory;

    protected $table = 'obat';

    protected $fillable = [
        'kode_obat',
        'kategori_id',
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

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriObat::class, 'kategori_id');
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
            ->orderBy('tanggal_kedaluwarsa', 'asc');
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

    public function isStokMenipis(): bool
    {
        return $this->total_stok <= $this->stok_minimum;
    }

    public function recalculateTotalStok(): int
    {
        $total = (int) $this->batches()->sum('stok');
        $this->update(['total_stok' => $total]);
        return $total;
    }
}
