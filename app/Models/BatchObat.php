<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchObat extends Model
{
    use HasFactory;

    protected $table = 'batch_obat';

    protected $fillable = [
        'obat_id',
        'nomor_batch',
        'tanggal_kedaluwarsa',
        'stok',
        'harga_beli',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kedaluwarsa' => 'date',
            'stok' => 'integer',
            'harga_beli' => 'decimal:2',
        ];
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    public function isExpired(): bool
    {
        return Carbon::parse($this->tanggal_kedaluwarsa)->isPast();
    }

    public function isExpiringSoon(int $days = 90): bool
    {
        $ed = Carbon::parse($this->tanggal_kedaluwarsa);
        return !$ed->isPast() && $ed->diffInDays(now()) <= $days;
    }

    public function sisaHari(): int
    {
        return (int) now()->startOfDay()->diffInDays(Carbon::parse($this->tanggal_kedaluwarsa)->startOfDay(), false);
    }
}
