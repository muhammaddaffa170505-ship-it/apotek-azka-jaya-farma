<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\Penjualan;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjualanAndPosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_view_penjualan_index(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/penjualan');

        $response->assertStatus(200);
        $response->assertSee('Riwayat Transaksi Penjualan Obat');
    }

    public function test_user_can_view_penjualan_create_page(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/penjualan/baru');

        $response->assertStatus(200);
        $response->assertSee('Kasir Apotek Azka Jaya Farma');
    }

    public function test_user_can_complete_sale_with_auto_fefo_stock_deduction_and_cash_in(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 10)->first();
        $initialTotalStock = $obat->total_stok;

        // Cari batch dengan tanggal kedaluwarsa paling dekat (FEFO)
        $earliestBatch = $obat->batches()->where('stok', '>', 0)->orderBy('tanggal_kedaluwarsa', 'asc')->first();
        $initialBatchStock = $earliestBatch->stok;

        $response = $this->actingAs($user)->post('/penjualan', [
            'nomor_invoice' => 'TRX-TEST-0001',
            'nama_pelanggan' => 'Ibu Siti Aminah',
            'metode_pembayaran' => 'tunai',
            'diskon' => 0,
            'jumlah_diterima' => 50000,
            'catatan' => 'Pembelian obat bebas resep',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => 2,
                    'harga_satuan' => $obat->harga_jual,
                    'batch_obat_id' => 'auto',
                ],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-TEST-0001')->first();
        $this->assertNotNull($penjualan);
        $response->assertRedirect('/penjualan/' . $penjualan->id);

        $expectedTotal = 2 * $obat->harga_jual;
        $this->assertEquals($expectedTotal, $penjualan->total_bayar);
        $this->assertEquals(50000 - $expectedTotal, $penjualan->kembalian);

        // Pastikan stok obat berkurang
        $this->assertEquals($initialTotalStock - 2, $obat->fresh()->total_stok);

        // Pastikan batch FEFO berkurang
        $this->assertEquals($initialBatchStock - 2, $earliestBatch->fresh()->stok);

        // Pastikan buku mutasi stok tercatat
        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $obat->id,
            'batch_obat_id' => $earliestBatch->id,
            'jenis_mutasi' => 'penjualan',
            'jumlah' => -2,
            'referensi_tipe' => 'penjualan',
            'referensi_id' => $penjualan->id,
        ]);

        // Pastikan arus kas masuk otomatis tercatat
        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'pemasukan',
            'kategori' => 'penjualan_obat',
            'nominal' => $expectedTotal,
            'metode_pembayaran' => 'tunai',
            'referensi_tipe' => 'penjualan',
            'referensi_id' => $penjualan->id,
        ]);
    }

    public function test_sale_with_discount_and_custom_customer_name(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 5)->first();

        $response = $this->actingAs($user)->post('/penjualan', [
            'nomor_invoice' => 'TRX-TEST-DISC-02',
            'nama_pelanggan' => 'Pak Joko Widodo',
            'metode_pembayaran' => 'tunai',
            'diskon' => 2000,
            'jumlah_diterima' => 100000,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => 1,
                    'harga_satuan' => $obat->harga_jual,
                    'batch_obat_id' => 'auto',
                ],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-TEST-DISC-02')->first();
        $this->assertNotNull($penjualan);

        $expectedTotal = $obat->harga_jual - 2000;
        $this->assertEquals($expectedTotal, $penjualan->total_bayar);
        $this->assertEquals('Pak Joko Widodo', $penjualan->nama_pelanggan);
        $this->assertEquals(100000 - $expectedTotal, $penjualan->kembalian);
    }

    public function test_sale_with_qris_payment(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 5)->first();

        $response = $this->actingAs($user)->post('/penjualan', [
            'nomor_invoice' => 'TRX-TEST-QRIS-03',
            'nama_pelanggan' => 'Pelanggan QRIS',
            'metode_pembayaran' => 'qris',
            'diskon' => 0,
            'jumlah_diterima' => $obat->harga_jual,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => 1,
                    'harga_satuan' => $obat->harga_jual,
                    'batch_obat_id' => 'auto',
                ],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-TEST-QRIS-03')->first();
        $this->assertNotNull($penjualan);
        $this->assertEquals('qris', $penjualan->metode_pembayaran);
        $this->assertEquals(0, $penjualan->kembalian);

        // Pada modul kas keuangan, qris dicatat sebagai transfer
        $this->assertDatabaseHas('transaksi_keuangan', [
            'referensi_tipe' => 'penjualan',
            'referensi_id' => $penjualan->id,
            'metode_pembayaran' => 'transfer',
        ]);
    }

    public function test_user_cannot_sell_medicine_exceeding_total_stock(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::first();
        $excessiveAmount = $obat->total_stok + 500;

        $response = $this->actingAs($user)->from('/penjualan/baru')->post('/penjualan', [
            'nomor_invoice' => 'TRX-TEST-OVER-04',
            'nama_pelanggan' => 'Pelanggan Melebihi Stok',
            'metode_pembayaran' => 'tunai',
            'diskon' => 0,
            'jumlah_diterima' => 10000000,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => $excessiveAmount,
                    'harga_satuan' => $obat->harga_jual,
                    'batch_obat_id' => 'auto',
                ],
            ],
        ]);

        $response->assertRedirect('/penjualan/baru');
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('penjualan', ['nomor_invoice' => 'TRX-TEST-OVER-04']);
    }

    public function test_user_can_view_penjualan_show_and_thermal_receipt(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 2)->first();

        $this->actingAs($user)->post('/penjualan', [
            'nomor_invoice' => 'TRX-VIEW-0005',
            'nama_pelanggan' => 'Ny. Maria Magdalena',
            'metode_pembayaran' => 'tunai',
            'diskon' => 0,
            'jumlah_diterima' => 50000,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => 1,
                    'harga_satuan' => $obat->harga_jual,
                    'batch_obat_id' => 'auto',
                ],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-VIEW-0005')->first();

        $responseShow = $this->actingAs($user)->get("/penjualan/{$penjualan->id}");
        $responseShow->assertStatus(200);
        $responseShow->assertSee('TRX-VIEW-0005');
        $responseShow->assertSee('Ny. Maria Magdalena');

        $responseCetak = $this->actingAs($user)->get("/penjualan/{$penjualan->id}/cetak");
        $responseCetak->assertStatus(200);
        $responseCetak->assertSee('Apotek Azka Jaya Farma');
        $responseCetak->assertSee('TRX-VIEW-0005');
    }
}
