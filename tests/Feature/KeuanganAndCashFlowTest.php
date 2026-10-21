<?php

namespace Tests\Feature;

use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganAndCashFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_view_keuangan_index_page(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/keuangan');

        $response->assertStatus(200);
        $response->assertSee('Manajemen Arus Kas');
    }

    public function test_user_can_record_manual_pemasukan_kas(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->post('/keuangan', [
            'jenis' => 'pemasukan',
            'kategori' => 'pendapatan_jasa',
            'nominal' => 150000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Penerimaan jasa konsultasi pola pengobatan pasien rawat jalan',
        ]);

        $response->assertRedirect('/keuangan');
        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'pemasukan',
            'kategori' => 'pendapatan_jasa',
            'nominal' => 150000,
            'referensi_tipe' => 'manual',
        ]);
    }

    public function test_user_can_record_manual_pengeluaran_kas_operasional(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->post('/keuangan', [
            'jenis' => 'pengeluaran',
            'kategori' => 'listrik_air',
            'nominal' => 350000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'transfer',
            'keterangan' => 'Pembayaran tagihan PLN & PDAM ruko apotek',
        ]);

        $response->assertRedirect('/keuangan');
        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'pengeluaran',
            'kategori' => 'listrik_air',
            'nominal' => 350000,
            'referensi_tipe' => 'manual',
        ]);
    }

    public function test_user_can_update_manual_kas_transaction(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $transaksi = TransaksiKeuangan::create([
            'kode_transaksi' => 'KAS-OUT-TEST-0001',
            'user_id' => $user->id,
            'jenis' => 'pengeluaran',
            'kategori' => 'operasional',
            'nominal' => 50000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'referensi_tipe' => 'manual',
            'keterangan' => 'Beli kertas struk thermal 10 roll',
        ]);

        $response = $this->actingAs($user)->put("/keuangan/{$transaksi->id}", [
            'kategori' => 'operasional',
            'nominal' => 75000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Beli kertas struk thermal 15 roll',
        ]);

        $response->assertRedirect('/keuangan');
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $transaksi->id,
            'nominal' => 75000,
            'keterangan' => 'Beli kertas struk thermal 15 roll',
        ]);
    }

    public function test_user_cannot_update_automated_transaction_from_sales(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $transaksiAuto = TransaksiKeuangan::create([
            'kode_transaksi' => 'KAS-IN-POS-TEST',
            'user_id' => $user->id,
            'jenis' => 'pemasukan',
            'kategori' => 'penjualan_obat',
            'nominal' => 100000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'referensi_tipe' => 'penjualan',
            'referensi_id' => 1,
            'keterangan' => 'Penjualan otomatis dari POS',
        ]);

        $response = $this->actingAs($user)->put("/keuangan/{$transaksiAuto->id}", [
            'kategori' => 'penjualan_obat',
            'nominal' => 50000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Mencoba manipulasi nilai transaksi otomatis',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(100000, $transaksiAuto->fresh()->nominal);
    }

    public function test_pemilik_can_delete_manual_kas_transaction(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $transaksi = TransaksiKeuangan::create([
            'kode_transaksi' => 'KAS-OUT-DELETE-TEST',
            'user_id' => $pemilik->id,
            'jenis' => 'pengeluaran',
            'kategori' => 'lain_lain',
            'nominal' => 20000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'referensi_tipe' => 'manual',
            'keterangan' => 'Uji coba hapus',
        ]);

        $response = $this->actingAs($pemilik)->delete("/keuangan/{$transaksi->id}");

        $response->assertRedirect('/keuangan');
        $this->assertDatabaseMissing('transaksi_keuangan', ['id' => $transaksi->id]);
    }

    public function test_kasir_cannot_delete_manual_kas_transaction(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $transaksi = TransaksiKeuangan::create([
            'kode_transaksi' => 'KAS-OUT-KASIR-TEST',
            'user_id' => $kasir->id,
            'jenis' => 'pengeluaran',
            'kategori' => 'lain_lain',
            'nominal' => 20000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'tunai',
            'referensi_tipe' => 'manual',
            'keterangan' => 'Uji coba kasir coba hapus',
        ]);

        $response = $this->actingAs($kasir)->delete("/keuangan/{$transaksi->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('transaksi_keuangan', ['id' => $transaksi->id]);
    }

    public function test_pemilik_cannot_delete_automated_transaction_from_purchases(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $transaksiAuto = TransaksiKeuangan::create([
            'kode_transaksi' => 'KAS-OUT-BUY-TEST',
            'user_id' => $pemilik->id,
            'jenis' => 'pengeluaran',
            'kategori' => 'pembelian_obat',
            'nominal' => 500000,
            'tanggal' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'transfer',
            'referensi_tipe' => 'pembelian',
            'referensi_id' => 1,
            'keterangan' => 'Pembelian obat dari faktur otomatis',
        ]);

        $response = $this->actingAs($pemilik)->delete("/keuangan/{$transaksiAuto->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('transaksi_keuangan', ['id' => $transaksiAuto->id]);
    }

    public function test_user_can_view_keuangan_cetak_report(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/keuangan/cetak');

        $response->assertStatus(200);
        $response->assertSee('Buku Rekapitulasi Arus Kas');
    }
}
