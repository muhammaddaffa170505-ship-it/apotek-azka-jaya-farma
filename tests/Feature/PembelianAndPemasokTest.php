<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembelianAndPemasokTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_view_pemasok_index(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/pemasok');

        $response->assertStatus(200);
        $response->assertSee('Data Pemasok');
    }

    public function test_user_can_create_new_pemasok(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->post('/pemasok', [
            'kode_pemasok' => 'PBF-9999',
            'nama_pemasok' => 'PT. Sehat Farma Mandiri',
            'nama_kontak' => 'Budi Santoso',
            'telepon' => '081234567899',
            'email' => 'order@sehatfarma.com',
            'alamat' => 'Kawasan Industri Rungkut, Surabaya',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/pemasok');
        $this->assertDatabaseHas('pemasok', [
            'kode_pemasok' => 'PBF-9999',
            'nama_pemasok' => 'PT. Sehat Farma Mandiri',
            'is_active' => true,
        ]);
    }

    public function test_user_can_update_pemasok(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();

        $response = $this->actingAs($user)->put("/pemasok/{$pemasok->id}", [
            'kode_pemasok' => $pemasok->kode_pemasok,
            'nama_pemasok' => $pemasok->nama_pemasok . ' (Updated)',
            'nama_kontak' => 'Sales Representative',
            'telepon' => '081122334455',
            'email' => $pemasok->email,
            'alamat' => 'Alamat baru',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/pemasok');
        $this->assertDatabaseHas('pemasok', [
            'id' => $pemasok->id,
            'nama_pemasok' => $pemasok->nama_pemasok . ' (Updated)',
        ]);
    }

    public function test_user_can_delete_pemasok_without_purchases(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::create([
            'kode_pemasok' => 'PBF-TEMP',
            'nama_pemasok' => 'Pemasok Uji Coba Hapus',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete("/pemasok/{$pemasok->id}");

        $response->assertRedirect('/pemasok');
        $this->assertDatabaseMissing('pemasok', ['id' => $pemasok->id]);
    }

    public function test_user_can_view_pembelian_index(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/pembelian');

        $response->assertStatus(200);
        $response->assertSee('Transaksi Pembelian Obat (PBF)');
    }

    public function test_user_can_view_pembelian_create_page(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/pembelian/baru');

        $response->assertStatus(200);
        $response->assertSee('Pencatatan Faktur Pembelian Obat');
    }

    public function test_user_can_store_pembelian_lunas_with_stock_increment_and_cash_out(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();
        $initialStock = $obat->total_stok;

        $response = $this->actingAs($user)->post('/pembelian', [
            'nomor_faktur' => 'FB-TEST-0001',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'catatan' => 'Faktur pengadaan obat batch baru',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-TEST-BUY-01',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(24)->toDateString(),
                    'jumlah' => 20,
                    'harga_beli_satuan' => 12000,
                ],
            ],
        ]);

        $pembelian = Pembelian::where('nomor_faktur', 'FB-TEST-0001')->first();
        $this->assertNotNull($pembelian);
        $response->assertRedirect('/pembelian/' . $pembelian->id);

        $this->assertEquals(240000, $pembelian->total_biaya);
        $this->assertEquals('lunas', $pembelian->status_pembayaran);

        // Pastikan stok bertambah
        $this->assertEquals($initialStock + 20, $obat->fresh()->total_stok);

        // Pastikan batch tersimpan
        $this->assertDatabaseHas('batch_obat', [
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-TEST-BUY-01',
            'stok' => 20,
        ]);

        // Pastikan mutasi stok tercatat
        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $obat->id,
            'jenis_mutasi' => 'pembelian',
            'jumlah' => 20,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);

        // Pastikan transaksi kas keluar otomatis tercatat
        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'pengeluaran',
            'kategori' => 'pembelian_obat',
            'nominal' => 240000,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);
    }

    public function test_user_can_store_pembelian_belum_lunas_without_cash_out(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();

        $response = $this->actingAs($user)->post('/pembelian', [
            'nomor_faktur' => 'FB-TEMPO-0002',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'belum_lunas',
            'metode_pembayaran' => 'transfer',
            'catatan' => 'Pembayaran tempo 30 hari',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-TEMPO-02',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(18)->toDateString(),
                    'jumlah' => 10,
                    'harga_beli_satuan' => 15000,
                ],
            ],
        ]);

        $pembelian = Pembelian::where('nomor_faktur', 'FB-TEMPO-0002')->first();
        $this->assertNotNull($pembelian);
        $this->assertEquals('belum_lunas', $pembelian->status_pembayaran);

        // Belum lunas tidak boleh mencatat kas keluar saat pembuatan
        $this->assertDatabaseMissing('transaksi_keuangan', [
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);
    }

    public function test_user_can_settle_hutang_pembelian(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();

        // Buat pembelian tempo
        $this->actingAs($user)->post('/pembelian', [
            'nomor_faktur' => 'FB-TEMPO-0003',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'belum_lunas',
            'metode_pembayaran' => 'transfer',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-TEMPO-03',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                    'jumlah' => 10,
                    'harga_beli_satuan' => 10000,
                ],
            ],
        ]);

        $pembelian = Pembelian::where('nomor_faktur', 'FB-TEMPO-0003')->first();

        // Lakukan pelunasan
        $response = $this->actingAs($user)->post("/pembelian/{$pembelian->id}/pelunasan", [
            'metode_pembayaran' => 'transfer',
            'tanggal_pelunasan' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect('/pembelian/' . $pembelian->id);
        $this->assertEquals('lunas', $pembelian->fresh()->status_pembayaran);

        // Pastikan sekarang tercatat pada kas keluar
        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'pengeluaran',
            'kategori' => 'pembelian_obat',
            'nominal' => 100000,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);
    }

    public function test_user_can_view_pembelian_show_and_cetak(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();

        $this->actingAs($user)->post('/pembelian', [
            'nomor_faktur' => 'FB-VIEW-0004',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-VIEW-04',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                    'jumlah' => 5,
                    'harga_beli_satuan' => 10000,
                ],
            ],
        ]);

        $pembelian = Pembelian::where('nomor_faktur', 'FB-VIEW-0004')->first();

        $responseShow = $this->actingAs($user)->get("/pembelian/{$pembelian->id}");
        $responseShow->assertStatus(200);
        $responseShow->assertSee('FB-VIEW-0004');

        $responseCetak = $this->actingAs($user)->get("/pembelian/{$pembelian->id}/cetak");
        $responseCetak->assertStatus(200);
        $responseCetak->assertSee('Bukti Penerimaan Faktur');
    }
}
