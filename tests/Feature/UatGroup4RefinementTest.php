<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenawaranVendor;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UatGroup4RefinementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_new_transaction_form_hides_auto_number_and_system_status_and_supports_quick_create_client(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        Klien::factory()->create();

        // Create form hides auto-generated number and system status, exposes quick-create client
        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.create'))
            ->assertOk()
            ->assertDontSee('Nomor Transaksi')
            ->assertDontSee('Status Transaksi (Otomatis)')
            ->assertSee('+ Tambah Klien Baru');

        // Quick-create client enforces Admin authorization and validation
        $this->actingAs($director)
            ->postJson(route('administrasi.klien.store'), ['nama_perusahaan' => 'PT A', 'alamat' => 'Sragen'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('administrasi.klien.store'), ['nama_perusahaan' => '', 'alamat' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_perusahaan', 'alamat']);

        $clientResp = $this->actingAs($admin)
            ->postJson(route('administrasi.klien.store'), [
                'nama_perusahaan' => 'PT Klien Cepat',
                'alamat' => 'Jl. Raya Sragen No. 1',
            ])
            ->assertCreated()
            ->assertJsonFragment(['nama_perusahaan' => 'PT Klien Cepat']);

        $clientId = (int) $clientResp->json('id_klien');

        // Creating transaction still generates nomor_transaksi and draft status automatically
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $clientId,
                'tanggal_transaksi' => '2026-12-08',
                'nama_proyek' => 'Proyek Quick Client',
                'jenis_pengadaan' => 'barang',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $tx = TransaksiPengadaan::query()->sole();
        $this->assertNotEmpty($tx->nomor_transaksi);
        $this->assertSame(TransaksiPengadaan::STATUS_DRAFT, $tx->status_transaksi);

        // Edit form still displays read-only Nomor Transaksi and Status Transaksi
        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.edit', $tx))
            ->assertOk()
            ->assertSee($tx->nomor_transaksi)
            ->assertSee('Status Transaksi (Otomatis)');
    }

    public function test_vendor_offer_form_supports_quick_create_vendor(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $tx = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $tx->id_transaksi,
            'jumlah' => 2,
        ]);
        Vendor::factory()->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$tx, $detail]))
            ->assertOk()
            ->assertSee('+ Tambah Vendor Baru');

        $this->actingAs($director)
            ->postJson(route('administrasi.vendor.store'), ['nama_vendor' => 'CV B', 'alamat' => 'Sragen'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('administrasi.vendor.store'), ['nama_vendor' => '', 'alamat' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_vendor', 'alamat']);

        $this->actingAs($admin)
            ->postJson(route('administrasi.vendor.store'), [
                'nama_vendor' => 'CV Vendor Cepat',
                'alamat' => 'Jl. Solo-Sragen',
            ])
            ->assertCreated()
            ->assertJsonFragment(['nama_vendor' => 'CV Vendor Cepat']);
    }

    public function test_standardized_lower_download_buttons_and_pks_pdf_title_without_extra_line(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create();

        $tx = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $tx->id_transaksi,
            'jumlah' => 2,
            'harga_beli' => '500000.00',
            'harga_jual' => '550000.00',
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '500000.00',
            'jumlah_ditawarkan' => 2,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $tx->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        $po = app(PurchaseOrderService::class)->create($tx, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
        ]);

        // Automatic invoice issuance already created the single invoice for the valid contract
        $invoice = Invoice::query()->where('id_kontrak', $kontrak->id_kontrak)->firstOrFail();
        $invoice->update([
            'total_terbayar' => '1100000.00',
            'status_invoice' => 'lunas',
        ]);

        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-07',
            'jumlah_pembayaran' => '1100000.00',
            'metode_pembayaran' => 'transfer_bank',
            'file_bukti_pembayaran' => 'pembayaran/bukti.pdf',
        ]);

        $kuitansi = Kuitansi::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nomor_kuitansi' => 'GFM/KWT/2026/701',
            'tanggal_terbit' => '2026-12-07',
            'jumlah_pembayaran' => '1100000.00',
        ]);

        // Kuitansi: no upper duplicate "Unduh PDF Kuitansi", single enabled lower "Unduh Kuitansi"
        $this->actingAs($admin)
            ->get(route('keuangan.kuitansi.show', $kuitansi))
            ->assertOk()
            ->assertDontSee('Unduh PDF Kuitansi')
            ->assertDontSee('Fitur unduh kuitansi belum tersedia')
            ->assertSee('Unduh Kuitansi')
            ->assertSee(route('keuangan.kuitansi.pdf', $kuitansi), false);

        // PO: no upper "Unduh PDF PO", single lower "Unduh Purchase Order" for Admin, Director, Field
        foreach ([$admin, $director, $field] as $actor) {
            $this->actingAs($actor)
                ->get(route('purchase-order.show', $po))
                ->assertOk()
                ->assertDontSee('Unduh PDF PO')
                ->assertSee('Unduh Purchase Order')
                ->assertSee(route('purchase-order.pdf', $po), false);
        }

        // Contract: no upper "Unduh PDF Kontrak", lower "Unduh Kontrak"
        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertDontSee('Unduh PDF Kontrak')
            ->assertSee('Unduh Kontrak')
            ->assertSee(route('administrasi.kontrak.pdf', $kontrak), false);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertDontSee('Unduh PDF Kontrak')
            ->assertSee('Unduh Kontrak')
            ->assertSee(route('direktur.kontrak.pdf', $kontrak), false);

        // Invoice: no upper "Unduh PDF Invoice", lower "Unduh Invoice"
        $this->actingAs($admin)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertDontSee('Unduh PDF Invoice')
            ->assertSee('Unduh Invoice')
            ->assertSee(route('keuangan.invoice.pdf', $invoice), false);

        // PKS PDF HTML: retains letterhead horizontal border, has NO double-rule below title
        $worker = TenagaKerja::create(['nama' => 'Dedi', 'keahlian' => 'Teknisi', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $pks = new Pks(['nomor_pks' => 'GFM/PKS/2026/099', 'tanggal_pembuatan' => '2026-12-08']);
        $pks->setRelation('transaksi', $tx);
        $pks->setRelation('tenagaKerja', $worker);

        $pksHtml = view('documents.pdf.pks', [
            'company' => config('company'),
            'assets' => ['logo' => null, 'stamp' => null, 'director_signature' => null],
            'pks' => $pks,
            'transaksi' => $tx,
            'worker' => $worker,
            'terms' => [
                'upah' => '3000000',
                'satuan_upah' => 'bulan',
                'jadwal_kerja' => '08.00 - 17.00',
                'waktu_istirahat' => '12.00 - 13.00',
                'ketentuan_lembur' => 'Sesuai persetujuan',
                'lokasi_penempatan' => 'Sragen',
                'durasi_kerja' => '3 bulan',
                'fasilitas' => '',
                'ketentuan_tambahan' => '',
            ],
            'showDirectorSignature' => false,
        ])->render();

        $this->assertStringContainsString('border-top: 2.5px solid #000000', $pksHtml);
        $this->assertStringContainsString('PERJANJIAN KERJA SAMA TENAGA KERJA', $pksHtml);
        $this->assertStringNotContainsString('class="double-rule"', $pksHtml);
    }
}
