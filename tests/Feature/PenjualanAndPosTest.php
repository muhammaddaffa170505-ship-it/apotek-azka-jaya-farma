<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\Penjualan;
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

    public function test_user_can_view_penjualan_index_and_create(): void
    {
        $user = User::where('username', 'kasir')->first();

        $this->actingAs($user)->get('/penjualan')
            ->assertStatus(200)
            ->assertSee('Riwayat Transaksi Penjualan Obat');

        $posResponse = $this->actingAs($user)->get('/penjualan/baru');
        $posResponse->assertStatus(200)
            ->assertSee('Kasir Apotek Azka Jaya Farma')
            ->assertSee('Filter Golongan Obat')
            ->assertSee('id="posGolonganFilter"', false)
            ->assertSee('value="all" selected>Semua Golongan</option>', false)
            ->assertSee('data-rak=', false)
            ->assertDontSee('id="categoryFilterContainer"', false)
            ->assertDontSee('filterByGolongan', false);

        foreach (Obat::GOLONGAN_OPTIONS as $gol) {
            $posResponse->assertSee($gol);
        }
    }

    public function test_user_can_complete_sale_with_auto_fefo_stock_deduction(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 10)->first();
        $initialTotalStock = $obat->total_stok;

        // Cari batch layak jual dengan tanggal kedaluwarsa paling dekat (FEFO)
        $earliestBatch = $obat->usableBatches()->first();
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
                ],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-TEST-0001')->first();
        $this->assertNotNull($penjualan);
        $response->assertRedirect('/penjualan/' . $penjualan->id);

        $expectedTotal = 2 * $obat->harga_jual;
        $this->assertEquals($expectedTotal, $penjualan->total_bayar);
        $this->assertEquals(50000 - $expectedTotal, $penjualan->kembalian);

        $this->assertEquals($initialTotalStock - 2, $obat->fresh()->total_stok);
        $this->assertEquals($initialBatchStock - 2, $earliestBatch->fresh()->stok);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $obat->id,
            'batch_obat_id' => $earliestBatch->id,
            'jenis_mutasi' => 'penjualan',
            'jumlah' => -2,
            'referensi_tipe' => 'penjualan',
            'referensi_id' => $penjualan->id,
        ]);
    }

    public function test_fefo_strictly_skips_expired_batches_and_uses_next_valid_batch(): void
    {
        $kasir = User::where('username', 'kasir')->first();

        $obat = Obat::create([
            'kode_obat' => 'OBT-ED-TEST',
            'nama_obat' => 'Obat Uji Anti Expired',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
            'harga_beli' => 5000,
            'harga_jual' => 10000,
            'stok_minimum' => 5,
            'total_stok' => 15,
            'is_active' => true,
        ]);

        // Batch 1 sudah kedaluwarsa (kemarin), stok 10 -> TIDAK BOLEH DIPAKAI!
        $expiredBatch = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-EXPIRED',
            'tanggal_kedaluwarsa' => Carbon::yesterday()->toDateString(),
            'stok' => 10,
            'harga_beli' => 5000,
        ]);

        // Batch 2 masih layak jual (30 hari lagi), stok 5
        $validBatch = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-VALID',
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(30)->toDateString(),
            'stok' => 5,
            'harga_beli' => 5000,
        ]);

        // Mencoba beli 6 unit (total fisik 15, tapi layak jual cuma 5) -> HARUS DITOLAK
        $failResponse = $this->actingAs($kasir)->from('/penjualan/baru')->post('/penjualan', [
            'nomor_invoice' => 'TRX-ED-FAIL-01',
            'metode_pembayaran' => 'tunai',
            'jumlah_diterima' => 100000,
            'items' => [['obat_id' => $obat->id, 'jumlah' => 6]],
        ]);
        $failResponse->assertRedirect('/penjualan/baru');
        $failResponse->assertSessionHasErrors('items');
        $this->assertEquals(10, $expiredBatch->fresh()->stok);

        // Beli 3 unit -> harus mengambil dari BATCH-VALID, bukan BATCH-EXPIRED
        $okResponse = $this->actingAs($kasir)->post('/penjualan', [
            'nomor_invoice' => 'TRX-ED-OK-02',
            'metode_pembayaran' => 'tunai',
            'jumlah_diterima' => 50000,
            'items' => [['obat_id' => $obat->id, 'jumlah' => 3]],
        ]);
        $okResponse->assertRedirect();

        $this->assertEquals(10, $expiredBatch->fresh()->stok);
        $this->assertEquals(2, $validBatch->fresh()->stok);
        $this->assertEquals(12, $obat->fresh()->total_stok);
    }

    public function test_server_enforces_master_price_and_cash_amount(): void
    {
        $kasir = User::where('username', 'kasir')->first();
        $obat = Obat::where('total_stok', '>=', 5)->first();

        // Mencoba mengirim harga_satuan palsu Rp 1 dan uang tunai kurang
        $failCash = $this->actingAs($kasir)->from('/penjualan/baru')->post('/penjualan', [
            'nomor_invoice' => 'TRX-UNDERPAY-01',
            'metode_pembayaran' => 'tunai',
            'jumlah_diterima' => 100,
            'items' => [
                ['obat_id' => $obat->id, 'jumlah' => 1, 'harga_satuan' => 1],
            ],
        ]);
        $failCash->assertRedirect('/penjualan/baru');
        $failCash->assertSessionHasErrors('jumlah_diterima');

        // Pembayaran cukup: harga harus tetap menggunakan harga master obat
        $this->actingAs($kasir)->post('/penjualan', [
            'nomor_invoice' => 'TRX-PRICE-LOCK-02',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['obat_id' => $obat->id, 'jumlah' => 2, 'harga_satuan' => 1],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-PRICE-LOCK-02')->first();
        $this->assertNotNull($penjualan);
        $this->assertEquals(2 * $obat->harga_jual, $penjualan->total_bayar);
    }

    public function test_pemilik_can_cancel_sale_and_restore_batch_stock(): void
    {
        $kasir = User::where('username', 'kasir')->first();
        $pemilik = User::where('username', 'pemilik')->first();
        $obat = Obat::where('total_stok', '>=', 5)->first();
        $batch = $obat->usableBatches()->first();
        $initialBatchStock = $batch->stok;

        $this->actingAs($kasir)->post('/penjualan', [
            'nomor_invoice' => 'TRX-CANCEL-01',
            'metode_pembayaran' => 'tunai',
            'jumlah_diterima' => 100000,
            'items' => [['obat_id' => $obat->id, 'jumlah' => 2]],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-CANCEL-01')->first();
        $this->assertEquals($initialBatchStock - 2, $batch->fresh()->stok);

        // Kasir tidak boleh membatalkan transaksi
        $this->actingAs($kasir)->post("/penjualan/{$penjualan->id}/batal", [
            'alasan_batal' => 'Kasir mencoba batalkan sendiri',
        ])->assertRedirect('/dashboard');
        $this->assertEquals('selesai', $penjualan->fresh()->status);

        // Pemilik membatalkan transaksi -> stok kembali
        $this->actingAs($pemilik)->post("/penjualan/{$penjualan->id}/batal", [
            'alasan_batal' => 'Salah input obat oleh kasir',
        ])->assertRedirect("/penjualan/{$penjualan->id}");

        $this->assertEquals('dibatalkan', $penjualan->fresh()->status);
        $this->assertEquals($initialBatchStock, $batch->fresh()->stok);
    }

    public function test_user_can_view_penjualan_show_and_thermal_receipt(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obats = Obat::where('total_stok', '>=', 2)->take(2)->get();
        $obat1 = $obats[0];
        $obat2 = $obats[1] ?? $obats[0];

        $this->actingAs($user)->post('/penjualan', [
            'nomor_invoice' => 'TRX-VIEW-0005',
            'nama_pelanggan' => 'Ny. Maria Magdalena',
            'metode_pembayaran' => 'tunai',
            'diskon' => 1000,
            'jumlah_diterima' => 100000,
            'items' => [
                ['obat_id' => $obat1->id, 'jumlah' => 1],
                ['obat_id' => $obat2->id, 'jumlah' => 1],
            ],
        ]);

        $penjualan = Penjualan::where('nomor_invoice', 'TRX-VIEW-0005')->with('details')->first();

        $this->actingAs($user)->get("/penjualan/{$penjualan->id}")
            ->assertStatus(200)
            ->assertSee('TRX-VIEW-0005')
            ->assertSee('Ny. Maria Magdalena');

        // 1. Uji cetak mode default (Thermal 80 mm) dengan multi item & identitas resmi apotek
        $thermalResponse = $this->actingAs($user)->get("/penjualan/{$penjualan->id}/cetak");
        $thermalResponse->assertStatus(200)
            ->assertSee('APOTEK AZKA JAYA FARMA')
            ->assertSee('Jln. Baringin RT 003/RW 013, Kel. Balai Gadang, Kec. Koto Tangah, Padang.')
            ->assertSee('HP: 081977040153')
            ->assertDontSee('Jl. Raya Farmasi No. 12')
            ->assertDontSee('0812-3456-7890')
            ->assertDontSee('503/SIA/DPMPTSP/2026')
            ->assertSee('TRX-VIEW-0005')
            ->assertSee('Ny. Maria Magdalena')
            ->assertSee($obat1->nama_obat)
            ->assertSee($obat2->nama_obat)
            ->assertSee('TOTAL TAGIHAN')
            ->assertSee(number_format($penjualan->total_bayar, 0, ',', '.'))
            ->assertSee(number_format($penjualan->jumlah_diterima, 0, ',', '.'))
            ->assertSee(number_format($penjualan->kembalian, 0, ',', '.'))
            ->assertSee($penjualan->details->first()->nomor_batch)
            ->assertSee('mode-thermal', false)
            ->assertSee('size: 80mm auto;', false)
            ->assertSee('Terima kasih atas kunjungan Anda.')
            ->assertSee('Semoga lekas sembuh dan sehat selalu.')
            ->assertSee('Obat yang sudah dibeli tidak dapat ditukar/dikembalikan.');

        // 2. Uji cetak mode Kertas A4
        $a4Response = $this->actingAs($user)->get("/penjualan/{$penjualan->id}/cetak?ukuran=a4");
        $a4Response->assertStatus(200)
            ->assertSee('mode-a4', false)
            ->assertSee('size: A4 portrait;', false)
            ->assertSee('APOTEK AZKA JAYA FARMA');
    }
}
