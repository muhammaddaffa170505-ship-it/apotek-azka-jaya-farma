<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyesuaianStok extends Model
{
    use HasFactory;

    protected $table = 'penyesuaian_stok';

    protected $fillable = [
        'kode_opname',
        'obat_id',
        'batch_obat_id',
        'user_id',
        'tanggal_opname',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'jenis_penyesuaian',
        'alasan',
        'status',
        'disetujui_oleh',
        'disetujui_pada',
        'catatan_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_opname' => 'date',
            'disetujui_pada' => 'datetime',
            'stok_sistem' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
        ];
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BatchObat::class, 'batch_obat_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function penggantians(): HasMany
    {
        return $this->hasMany(PenggantianObat::class, 'penyesuaian_stok_id');
    }

    public function totalDiganti(): int
    {
        return (int) $this->penggantians()->sum('jumlah_pengganti');
    }

    public function sisaBelumDiganti(): int
    {
        $rusakTotal = abs($this->selisih);
        $sisa = $rusakTotal - $this->totalDiganti();
        return max(0, $sisa);
    }
}
