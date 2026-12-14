<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenggantianObat extends Model
{
    use HasFactory;

    protected $table = 'penggantian_obat';

    protected $fillable = [
        'nomor_penggantian',
        'penyesuaian_stok_id',
        'obat_id',
        'pemasok_id',
        'user_id',
        'batch_rusak_id',
        'tanggal_penggantian',
        'jumlah_rusak',
        'kurangi_stok_rusak',
        'nomor_faktur_asal',
        'batch_pengganti_id',
        'nomor_batch_pengganti',
        'tanggal_kedaluwarsa_pengganti',
        'jumlah_pengganti',
        'alasan',
        'keterangan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penggantian' => 'date',
            'tanggal_kedaluwarsa_pengganti' => 'date',
            'jumlah_rusak' => 'integer',
            'jumlah_pengganti' => 'integer',
            'kurangi_stok_rusak' => 'boolean',
        ];
    }

    public function penyesuaianStok(): BelongsTo
    {
        return $this->belongsTo(PenyesuaianStok::class, 'penyesuaian_stok_id');
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function batchRusak(): BelongsTo
    {
        return $this->belongsTo(BatchObat::class, 'batch_rusak_id');
    }

    public function batchPengganti(): BelongsTo
    {
        return $this->belongsTo(BatchObat::class, 'batch_pengganti_id');
    }
}
