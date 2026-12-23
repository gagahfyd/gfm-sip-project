<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class ServiceProcurementEndToEndTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-20 11:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_complete_service_procurement_and_workforce_lifecycle_across_roles_and_dashboards(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin Jasa']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur Jasa']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Lapangan Jasa']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien E2E Jasa']);
        $worker = TenagaKerja::create([
            'nama' => 'Dian Kusuma',
            'keahlian' => 'Network Architect',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        // 1. Admin creates service transaction (lunas) + service detail with posisi_tenaga_kerja (no vendor offers)
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Managed Service Infrastruktur E2E',
                'jenis_pengadaan' => 'jasa',
                'deskripsi' => 'Penempatan tenaga ahli jaringan.',
                'status_transaksi' => 'draft',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Tenaga Ahli Jaringan',
                'posisi_tenaga_kerja' => 'Network Architect',
                'jumlah' => 2,
                'satuan' => 'orang',
                'harga_beli' => '4000000.00',
                'persentase_markup' => '10.00',
            ])
            ->assertRedirect();

        $this->assertSame('8800000.00', $transaksi->fresh()->total_harga_jual);

        // 2. Contract draft -> diajukan -> approved -> signed upload (valid)
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi))->assertRedirect();
        $kontrak = Kontrak::query()->sole();

        $this->actingAs($admin)->post(route('administrasi.kontrak.ajukan', $kontrak))->assertRedirect();
        $this->actingAs($director)->post(route('direktur.kontrak.setujui', $kontrak))->assertRedirect();
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-jasa.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);

        // 3. Invoice issued (8,800,000.00) & paid in full with mandatory private proof
        $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak))->assertRedirect();
        $invoice = Invoice::query()->sole();

        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '8800000.00',
            'metode_pembayaran' => 'transfer_bank',
            'keterangan' => 'Pelunasan jasa',
        ])->assertRedirect();

        $this->assertSame('lunas', $invoice->fresh()->status_invoice);

        // 4. PKS draft -> menunggu_tanda_tangan -> ditandatangani (private PDF upload + secure download)
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker->id_tenaga_kerja,
                'tanggal_pembuatan' => '2026-12-20',
            ])
            ->assertRedirect();

        $pks = Pks::query()->sole();
        $this->assertSame('GFM/PKS/2026/001', $pks->nomor_pks);

        $this->actingAs($admin)
            ->patch(route('administrasi.pks.menunggu-tanda-tangan', $pks))
            ->assertRedirect(route('pks.show', $pks));

        $this->actingAs($admin)
            ->post(route('administrasi.pks.unggah', $pks), [
                'file_pks' => UploadedFile::fake()->create('pks-dian.pdf', 120, 'application/pdf'),
                'tanggal_penandatanganan' => '2026-12-20',
            ])
            ->assertRedirect(route('pks.show', $pks));

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DITANDATANGANI, $pks->status_pks);
        $this->actingAs($director)->get(route('pks.dokumen', $pks))->assertOk()->assertDownload('GFM-PKS-2026-001.pdf');

        // 5. Placement direncanakan -> berlangsung (syncs worker & dashboards) -> selesai (reverts worker & dashboards)
        $this->actingAs($admin)
            ->post(route('administrasi.penempatan-sdm.store', $pks), [
                'posisi_pekerjaan' => 'Network Architect',
                'lokasi_proyek' => 'Sragen DC',
                'tanggal_mulai' => '2026-12-20',
            ])
            ->assertRedirect();

        $placement = PenempatanSdm::query()->sole();
        $this->assertSame(PenempatanSdm::STATUS_DIRENCANAKAN, $placement->status_penempatan);

        $this->actingAs($admin)
            ->patch(route('administrasi.penempatan-sdm.aktifkan', $placement))
            ->assertRedirect(route('penempatan-sdm.show', $placement));

        $this->assertSame(PenempatanSdm::STATUS_BERLANGSUNG, $placement->fresh()->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_DITEMPATKAN, $worker->fresh()->status);

        $adminActiveDash = $this->actingAs($admin)->get(route('administrasi.index'))->assertOk()->viewData('dashboard');
        $directorActiveDash = $this->actingAs($director)->get(route('direktur.index'))->assertOk()->viewData('dashboard');
        $this->assertSame(1, $adminActiveDash['kpis']['penempatan_berlangsung']);
        $this->assertSame(1, $directorActiveDash['kpis']['penempatan_berlangsung']);
        $this->assertSame('8800000.00', $directorActiveDash['financials']['nilai_kontrak_valid']);

        $this->actingAs($admin)
            ->patch(route('administrasi.penempatan-sdm.selesai', $placement), [
                'tanggal_selesai' => '2026-12-28',
            ])
            ->assertRedirect(route('penempatan-sdm.show', $placement));

        $this->assertSame(PenempatanSdm::STATUS_SELESAI, $placement->fresh()->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_TERSEDIA, $worker->fresh()->status);

        $directorDoneDash = $this->actingAs($director)->get(route('direktur.index'))->assertOk()->viewData('dashboard');
        $this->assertSame(0, $directorDoneDash['kpis']['penempatan_berlangsung']);

        // 6. Field Receiver remains strictly isolated from service/workforce/finance modules
        $this->actingAs($field)->get(route('pks.index'))->assertForbidden();
        $this->actingAs($field)->get(route('pks.dokumen', $pks))->assertForbidden();
        $this->actingAs($field)->get(route('penempatan-sdm.index'))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.invoice.index'))->assertForbidden();
        $fieldHtml = (string) $this->actingAs($field)->get(route('lapangan.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Dian Kusuma', $fieldHtml);
        $this->assertStringNotContainsString('8.800.000', $fieldHtml);
    }
}
