<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian';

    protected $fillable = [
        'nomor_faktur',
        'pemasok_id',
        'user_id',
        'tanggal_pembelian',
        'total_biaya',
        'status_pembayaran',
        'tanggal_jatuh_tempo',
        'tanggal_pelunasan',
        'metode_pembayaran',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pembelian' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_pelunasan' => 'date',
            'total_biaya' => 'decimal:2',
        ];
    }

    /**
     * Batas hari pengingat sebelum tanggal jatuh tempo (terkonfigurasi di config/apotek.php).
     */
    public static function dueReminderDays(): int
    {
        return max(1, (int) config('apotek.pembelian.due_reminder_days', 7));
    }

    public function isBelumLunas(): bool
    {
        return $this->status_pembayaran === 'belum_lunas';
    }

    /**
     * Menghitung selisih hari dari hari ini hingga tanggal jatuh tempo.
     * Negatif = sudah lewat jatuh tempo, 0 = hari ini, Positif = sisa hari menuju jatuh tempo.
     */
    public function sisaHariJatuhTempo(): ?int
    {
        if (! $this->isBelumLunas() || ! $this->tanggal_jatuh_tempo) {
            return null;
        }

        return (int) Carbon::today()->diffInDays(
            $this->tanggal_jatuh_tempo->copy()->startOfDay(),
            false
        );
    }

    /**
     * Mengembalikan metadata status dan pesan peringatan jatuh tempo untuk ditampilkan di UI.
     *
     * @return array<string, string>|null
     */
    public function statusJatuhTempo(): ?array
    {
        $sisaHari = $this->sisaHariJatuhTempo();
        if ($sisaHari === null) {
            return null;
        }

        $tglFormatted = $this->tanggal_jatuh_tempo->format('d/m/Y');

        if ($sisaHari < 0) {
            $terlambat = abs($sisaHari);
            return [
                'level' => 'overdue',
                'badge_class' => 'bg-danger text-white',
                'alert_class' => 'alert-danger',
                'icon' => 'bi-exclamation-octagon-fill',
                'label' => "Terlambat {$terlambat} hari",
                'message' => "Faktur #{$this->nomor_faktur} sudah melewati tanggal jatuh tempo ({$tglFormatted}) selama {$terlambat} hari. Segera lakukan pelunasan.",
            ];
        }

        if ($sisaHari === 0) {
            return [
                'level' => 'due_today',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'alert_class' => 'alert-danger',
                'icon' => 'bi-alarm-fill',
                'label' => 'Jatuh tempo hari ini',
                'message' => "Faktur #{$this->nomor_faktur} jatuh tempo HARI INI ({$tglFormatted}). Segera selesaikan pembayaran kepada pemasok.",
            ];
        }

        if ($sisaHari <= self::dueReminderDays()) {
            return [
                'level' => 'upcoming',
                'badge_class' => 'bg-warning text-dark',
                'alert_class' => 'alert-warning',
                'icon' => 'bi-exclamation-triangle-fill',
                'label' => "Tempo {$sisaHari} hari lagi",
                'message' => "Pengingat: Faktur #{$this->nomor_faktur} mendekati tanggal jatuh tempo ({$tglFormatted}, {$sisaHari} hari lagi).",
            ];
        }

        return [
            'level' => 'normal',
            'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
            'alert_class' => 'alert-info',
            'icon' => 'bi-calendar-event',
            'label' => "Tempo: {$tglFormatted}",
            'message' => "Faktur #{$this->nomor_faktur} berstatus belum lunas dengan batas jatuh tempo pada {$tglFormatted} ({$sisaHari} hari lagi).",
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'pembelian_id');
    }

    public function transaksiKeuangan(): HasOne
    {
        return $this->hasOne(TransaksiKeuangan::class, 'referensi_id')
            ->where('referensi_tipe', 'pembelian');
    }
}
