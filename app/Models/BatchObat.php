<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('stok', '>', 0);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->whereDate('tanggal_kedaluwarsa', '>', Carbon::today()->toDateString());
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('tanggal_kedaluwarsa', '<=', Carbon::today()->toDateString());
    }

    public function scopeExpiringSoon(Builder $query, int $days = 90): Builder
    {
        $today = Carbon::today()->toDateString();
        $limit = Carbon::today()->addDays($days)->toDateString();

        return $query->whereDate('tanggal_kedaluwarsa', '>', $today)
            ->whereDate('tanggal_kedaluwarsa', '<=', $limit);
    }

    public function scopeFefo(Builder $query): Builder
    {
        return $query->orderBy('tanggal_kedaluwarsa', 'asc')
            ->orderBy('id', 'asc');
    }

    public function isExpired(): bool
    {
        return $this->sisaHari() <= 0;
    }

    public function isExpiringSoon(int $days = 90): bool
    {
        $sisa = $this->sisaHari();
        return $sisa > 0 && $sisa <= $days;
    }

    public function sisaHari(): int
    {
        return (int) now()->startOfDay()->diffInDays(Carbon::parse($this->tanggal_kedaluwarsa)->startOfDay(), false);
    }
}
