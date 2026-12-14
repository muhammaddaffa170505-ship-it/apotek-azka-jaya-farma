<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemasok extends Model
{
    use HasFactory;

    protected $table = 'pemasok';

    protected $fillable = [
        'kode_pemasok',
        'nama_pemasok',
        'telepon',
        'email',
        'alamat',
        'nama_kontak',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pembelians(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'pemasok_id');
    }

    public function penggantianObats(): HasMany
    {
        return $this->hasMany(PenggantianObat::class, 'pemasok_id');
    }
}
