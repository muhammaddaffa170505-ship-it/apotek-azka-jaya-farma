<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penjualan extends Model
{
    use HasFactory;

    protected $table = 'penjualan';

    protected $fillable = [
        'nomor_invoice',
        'user_id',
        'tanggal_penjualan',
        'nama_pelanggan',
        'total_harga',
        'diskon',
        'total_bayar',
        'jumlah_diterima',
        'kembalian',
        'metode_pembayaran',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penjualan' => 'datetime',
            'total_harga' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'jumlah_diterima' => 'decimal:2',
            'kembalian' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'penjualan_id');
    }

    public function transaksiKeuangan(): HasOne
    {
        return $this->hasOne(TransaksiKeuangan::class, 'referensi_id')
            ->where('referensi_tipe', 'penjualan');
    }

    public function totalLabaKotor(): float
    {
        return (float) $this->details->sum(function ($item) {
            return ($item->harga_satuan - $item->harga_beli_satuan) * $item->jumlah;
        }) - (float) $this->diskon;
    }
}
