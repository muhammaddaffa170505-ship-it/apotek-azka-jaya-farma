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

    public function test_user_can_view_penerimaan_index_and_create(): void
    {
        $user = User::where('username', 'kasir')->first();

        $indexResponse = $this->actingAs($user)->get('/penerimaan');
        $indexResponse->assertStatus(200)
            ->assertSee('Penerimaan Obat dari Pemasok')
            ->assertSee('Faktur Penerimaan Obat')
            ->assertSee('Kelola Pemasok')
            ->assertSee(route('pemasok.index'), false)
            ->assertSee('Catat Penerimaan Obat')
            ->assertDontSee('Data Pemasok (PBF)')
            ->assertDontSee('tab-pemasok-btn', false)
            ->assertDontSee('tab-pemasok-pane', false);

        // Pencarian dan filter faktur tetap berjalan
        $pembelian = Pembelian::first();
        if ($pembelian) {
            $this->actingAs($user)->get('/penerimaan?search=' . urlencode($pembelian->nomor_faktur))
                ->assertStatus(200)
                ->assertSee($pembelian->nomor_faktur);
        }

        $this->actingAs($user)->get('/penerimaan/baru')
            ->assertStatus(200)
            ->assertSee('Catat Penerimaan Obat dari Pemasok');
    }

    public function test_pemasok_with_purchases_is_deactivated_instead_of_deleted(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasokWithPurchase = Pemasok::has('pembelians')->first();

        $response = $this->actingAs($user)->delete("/pemasok/{$pemasokWithPurchase->id}");

        $response->assertRedirect('/pemasok');
        $response->assertSessionHas('info');
        $this->assertDatabaseHas('pemasok', [
            'id' => $pemasokWithPurchase->id,
            'is_active' => false,
        ]);
    }

    public function test_user_can_store_penerimaan_and_auto_increment_stock(): void
    {
        $user = User::where('username', 'kasir')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();
        $initialStock = $obat->total_stok;

        $response = $this->actingAs($user)->post('/penerimaan', [
            'nomor_faktur' => 'FB-TEST-0001',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'catatan' => 'Faktur penerimaan obat batch baru',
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
        $response->assertRedirect('/penerimaan/' . $pembelian->id);

        $this->assertEquals(240000, $pembelian->total_biaya);
        $this->assertEquals($initialStock + 20, $obat->fresh()->total_stok);

        $this->assertDatabaseHas('batch_obat', [
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-TEST-BUY-01',
            'stok' => 20,
        ]);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $obat->id,
            'jenis_mutasi' => 'pembelian',
            'jumlah' => 20,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);
    }

    public function test_penerimaan_rejects_mismatched_expiry_date_for_existing_batch(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $existingBatch = BatchObat::first();

        $response = $this->actingAs($user)->from('/penerimaan/baru')->post('/penerimaan', [
            'nomor_faktur' => 'FB-MISMATCH-01',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'items' => [
                [
                    'obat_id' => $existingBatch->obat_id,
                    'nomor_batch' => $existingBatch->nomor_batch,
                    'tanggal_kedaluwarsa' => Carbon::parse($existingBatch->tanggal_kedaluwarsa)->addDays(30)->toDateString(),
                    'jumlah' => 5,
                    'harga_beli_satuan' => 10000,
                ],
            ],
        ]);

        $response->assertRedirect('/penerimaan/baru');
        $response->assertSessionHasErrors('items.0.tanggal_kedaluwarsa');
        $this->assertDatabaseMissing('pembelian', ['nomor_faktur' => 'FB-MISMATCH-01']);
    }

    public function test_user_can_view_penerimaan_show_and_cetak(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();

        $this->actingAs($user)->post('/penerimaan', [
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

        $this->actingAs($user)->get("/penerimaan/{$pembelian->id}")
            ->assertStatus(200)
            ->assertSee('FB-VIEW-0004');

        $this->actingAs($user)->get("/penerimaan/{$pembelian->id}/cetak")
            ->assertStatus(200)
            ->assertSee('Bukti Penerimaan Faktur');
    }

    public function test_penerimaan_create_renders_payment_toggle_and_quick_obat_modal(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/penerimaan/baru');
        $response->assertStatus(200)
            ->assertSee('metode_pembayaran_wrapper', false)
            ->assertSee('jatuh_tempo_wrapper', false)
            ->assertSee('togglePaymentFields', false)
            ->assertSee('+ Obat Baru')
            ->assertSee('modalTambahObatQuick', false)
            ->assertDontSee('name="kategori_id"', false);

        foreach (Obat::GOLONGAN_OPTIONS as $gol) {
            $response->assertSee($gol);
        }
    }

    public function test_belum_lunas_requires_due_date_hides_fake_method_and_does_not_record_cash_outflow_until_paid(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();
        $obat = Obat::first();
        $today = Carbon::today()->toDateString();

        // 1. Jika belum_lunas tanpa tanggal_jatuh_tempo -> validasi gagal
        $failResp = $this->actingAs($user)->from('/penerimaan/baru')->post('/penerimaan', [
            'nomor_faktur' => 'FB-TEMPO-FAIL',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => $today,
            'status_pembayaran' => 'belum_lunas',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-TEMPO-00',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                    'jumlah' => 5,
                    'harga_beli_satuan' => 10000,
                ],
            ],
        ]);
        $failResp->assertRedirect('/penerimaan/baru');
        $failResp->assertSessionHasErrors('tanggal_jatuh_tempo');

        // 2. Jika lunas tanpa metode_pembayaran -> validasi gagal
        $failLunas = $this->actingAs($user)->from('/penerimaan/baru')->post('/penerimaan', [
            'nomor_faktur' => 'FB-LUNAS-FAIL',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => $today,
            'status_pembayaran' => 'lunas',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-LUNAS-00',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                    'jumlah' => 5,
                    'harga_beli_satuan' => 10000,
                ],
            ],
        ]);
        $failLunas->assertRedirect('/penerimaan/baru');
        $failLunas->assertSessionHasErrors('metode_pembayaran');

        // 3. Simpan belum_lunas dengan tanggal_jatuh_tempo (tanpa metode_pembayaran) -> sukses & metode_pembayaran NULL
        $dueSoon = Carbon::today()->addDays(3)->toDateString();
        $okResp = $this->actingAs($user)->post('/penerimaan', [
            'nomor_faktur' => 'FB-TEMPO-0001',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => $today,
            'status_pembayaran' => 'belum_lunas',
            'tanggal_jatuh_tempo' => $dueSoon,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'nomor_batch' => 'BATCH-TEMPO-01',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                    'jumlah' => 10,
                    'harga_beli_satuan' => 15000,
                ],
            ],
        ]);

        $pembelian = Pembelian::where('nomor_faktur', 'FB-TEMPO-0001')->first();
        $this->assertNotNull($pembelian);
        $okResp->assertRedirect('/penerimaan/' . $pembelian->id);

        $this->assertEquals('belum_lunas', $pembelian->status_pembayaran);
        $this->assertNull($pembelian->metode_pembayaran);
        $this->assertEquals($dueSoon, $pembelian->tanggal_jatuh_tempo?->toDateString());
        $this->assertNull($pembelian->tanggal_pelunasan);

        // Tidak boleh ada transaksi pengeluaran kas sebelum dilunasi
        $this->assertDatabaseMissing('transaksi_keuangan', [
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
        ]);

        // Cek pengingat jatuh tempo terkonfigurasi: default 7 hari menampilkan peringatan (3 hari <= 7)
        config(['apotek.pembelian.due_reminder_days' => 7]);
        $statusSoon = $pembelian->statusJatuhTempo();
        $this->assertEquals('upcoming', $statusSoon['level']);

        // Jika konfigurasi diubah menjadi 2 hari -> 3 hari lagi belum masuk window peringatan
        config(['apotek.pembelian.due_reminder_days' => 2]);
        $this->assertEquals('normal', $pembelian->fresh()->statusJatuhTempo()['level']);
        config(['apotek.pembelian.due_reminder_days' => 7]);

        // Cek status jatuh tempo hari ini & terlambat
        $pembelian->update(['tanggal_jatuh_tempo' => Carbon::today()->toDateString()]);
        $this->assertEquals('due_today', $pembelian->fresh()->statusJatuhTempo()['level']);
        $this->actingAs($user)->get('/penerimaan')->assertSee('Jatuh tempo hari ini');

        $pembelian->update(['tanggal_jatuh_tempo' => Carbon::today()->subDays(2)->toDateString()]);
        $this->assertEquals('overdue', $pembelian->fresh()->statusJatuhTempo()['level']);
        $this->actingAs($user)->get('/penerimaan/' . $pembelian->id)->assertSee('Terlambat')
            ->assertSee('Lunasi Sekarang');

        // 4. Pelunasan faktur -> status menjadi lunas, metode terisi, dan pengeluaran kas tercatat
        $pelunasanResp = $this->actingAs($user)->post("/penerimaan/{$pembelian->id}/pelunasan", [
            'metode_pembayaran' => 'transfer',
        ]);
        $pelunasanResp->assertRedirect('/penerimaan/' . $pembelian->id);

        $pembelian->refresh();
        $this->assertEquals('lunas', $pembelian->status_pembayaran);
        $this->assertEquals('transfer', $pembelian->metode_pembayaran);
        $this->assertNotNull($pembelian->tanggal_pelunasan);
        $this->assertNull($pembelian->statusJatuhTempo());

        $this->assertDatabaseHas('transaksi_keuangan', [
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
            'jenis' => 'pengeluaran',
            'metode_pembayaran' => 'transfer',
            'nominal' => 150000,
        ]);
    }

    public function test_quick_add_obat_via_ajax_from_penerimaan_creates_zero_stock_and_integrates_into_purchase(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $pemasok = Pemasok::first();

        // 1. Tambah obat baru melalui AJAX dari modal + Obat Baru
        $ajaxResponse = $this->actingAs($user)->postJson('/obat', [
            'kode_obat' => 'OBT-QUICK-01',
            'nama_obat' => 'Salbutamol Inhaler Quick',
            'golongan_obat' => 'Obat Medis Siap Pakai',
            'satuan' => 'Botol',
            'harga_beli' => 45000,
            'harga_jual' => 60000,
            'stok_minimum' => 4,
            'lokasi_rak' => 'Rak Khusus B-01',
            'deskripsi' => 'Ditambahkan langsung dari halaman penerimaan obat',
        ]);

        $ajaxResponse->assertStatus(201)
            ->assertJsonPath('obat.kode_obat', 'OBT-QUICK-01')
            ->assertJsonPath('obat.nama_obat', 'Salbutamol Inhaler Quick')
            ->assertJsonPath('obat.total_stok', 0);

        $obatBaru = Obat::where('kode_obat', 'OBT-QUICK-01')->first();
        $this->assertNotNull($obatBaru);
        $this->assertEquals(0, $obatBaru->total_stok);

        // 2. Simpan penerimaan obat memakai obat baru tersebut -> barulah stok bertambah
        $this->actingAs($user)->post('/penerimaan', [
            'nomor_faktur' => 'FB-QUICK-OBT-01',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'items' => [
                [
                    'obat_id' => $obatBaru->id,
                    'nomor_batch' => 'BATCH-Q-01',
                    'tanggal_kedaluwarsa' => Carbon::today()->addMonths(18)->toDateString(),
                    'jumlah' => 12,
                    'harga_beli_satuan' => 46000,
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals(12, $obatBaru->fresh()->total_stok);
        $this->assertDatabaseHas('batch_obat', [
            'obat_id' => $obatBaru->id,
            'nomor_batch' => 'BATCH-Q-01',
            'stok' => 12,
        ]);
    }
}
