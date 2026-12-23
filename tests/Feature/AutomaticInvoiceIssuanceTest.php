<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Finance\InvoiceIssuanceService;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutomaticInvoiceIssuanceTest extends TestCase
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

    public function test_goods_contract_upload_to_valid_automatically_issues_one_invoice_and_supports_dp_pelunasan_pdfs(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.00',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Kompresor Industri',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_beli' => '1000000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '1100000.00',
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-05',
            'harga_penawaran' => '1000000.00',
            'jumlah_ditawarkan' => 2,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'status_kontrak' => 'disetujui',
            'tanggal_pengajuan' => '2026-12-06',
            'tanggal_persetujuan' => '2026-12-07',
        ]);

        // Before signed upload, no invoice exists
        $this->assertDatabaseCount('invoice', 0);

        // Uploading signed contract validates contract and automatically issues 1 invoice
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-barang-valid.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);
        $this->assertDatabaseCount('invoice', 1);

        $invoice = Invoice::query()->sole();
        $this->assertSame($kontrak->id_kontrak, $invoice->id_kontrak);
        $this->assertSame('2200000.00', $invoice->total_tagihan);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);

        // Admin contract detail shows Lihat Invoice + DP & Pelunasan PDF links, never manual Terbitkan Invoice
        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertDontSee('Terbitkan Invoice')
            ->assertSee($invoice->nomor_invoice)
            ->assertSee(route('keuangan.invoice.show', $invoice), false)
            ->assertSee('PDF Invoice DP')
            ->assertSee('PDF Invoice Pelunasan');

        // DP and Pelunasan PDFs render cleanly for Admin & Director and stay forbidden for Field Receiver
        foreach ([$admin, $director] as $actor) {
            $dp = $this->actingAs($actor)->get(route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'dp']));
            $dp->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $dp->getContent());

            $pelunasan = $this->actingAs($actor)->get(route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'pelunasan']));
            $pelunasan->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pelunasan->getContent());
        }

        $this->actingAs($field)->get(route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'dp']))->assertForbidden();
    }

    public function test_services_contract_upload_to_valid_automatically_issues_one_invoice(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '6000000.00',
            'total_harga_jual' => '6600000.00',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Operator',
            'posisi_tenaga_kerja' => 'Operator Lapangan',
            'jumlah' => 2,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '3300000.00',
        ]);

        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'status_kontrak' => 'disetujui',
            'tanggal_pengajuan' => '2026-12-06',
            'tanggal_persetujuan' => '2026-12-07',
        ]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-jasa-valid.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('invoice', 1);
        $invoice = Invoice::query()->sole();
        $this->assertSame($kontrak->id_kontrak, $invoice->id_kontrak);
        $this->assertSame('6600000.00', $invoice->total_tagihan);
    }

    public function test_repeated_lifecycle_sync_and_issuance_calls_are_idempotent(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);

        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-08',
        ]);

        $lifecycle = app(TransactionLifecycleService::class);
        $issuance = app(InvoiceIssuanceService::class);

        $lifecycle->syncById($transaksi->id_transaksi);
        $firstInvoice = Invoice::query()->sole();

        // Repeated lifecycle syncs and service calls must never create duplicates
        $lifecycle->syncById($transaksi->id_transaksi);
        $lifecycle->sync($transaksi->fresh());
        $secondRef = $issuance->ensureIssuedForValidContract($kontrak->fresh());

        $this->assertDatabaseCount('invoice', 1);
        $this->assertSame($firstInvoice->id_invoice, $secondRef?->id_invoice);
    }

    public function test_non_valid_contracts_never_receive_automatic_invoices(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();
        $lifecycle = app(TransactionLifecycleService::class);
        $issuance = app(InvoiceIssuanceService::class);

        foreach (['draft', 'diajukan', 'ditolak', 'disetujui', 'dibatalkan'] as $status) {
            $transaksi = TransaksiPengadaan::factory()->create([
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'jenis_pengadaan' => 'barang',
                'total_harga_beli' => '1000000.00',
                'total_harga_jual' => '1100000.00',
            ]);

            $kontrak = Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
                'tanggal_validasi' => null,
            ]);

            $this->assertNull($issuance->ensureIssuedForValidContract($kontrak));
            $lifecycle->syncById($transaksi->id_transaksi);
        }

        $this->assertDatabaseCount('invoice', 0);
    }
}
