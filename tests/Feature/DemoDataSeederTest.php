<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_demo_seeder_is_idempotent_preserves_existing_records_and_populates_all_three_dashboards(): void
    {
        // Pre-existing real users and an unrelated client must never be modified or deleted.
        $admin = User::factory()->withRole(UserRole::ADMIN)->create([
            'nama' => 'Admin Real',
            'username' => 'admin_real',
            'status' => true,
        ]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create([
            'nama' => 'Direktur Real',
            'username' => 'direktur_real',
            'status' => true,
        ]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create([
            'nama' => 'Lapangan Real',
            'username' => 'lapangan_real',
            'status' => true,
        ]);
        $unrelatedKlien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Eksisting Non-Demo']);

        // Run seeder twice to prove strict idempotency.
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        // Existing users & unrelated client untouched; no extra demo users created when active users already exist.
        $this->assertSame(3, User::query()->count());
        $this->assertSame('Admin Real', $admin->fresh()->nama);
        $this->assertSame('Direktur Real', $director->fresh()->nama);
        $this->assertSame('Lapangan Real', $field->fresh()->nama);
        $this->assertDatabaseHas('klien', ['id_klien' => $unrelatedKlien->id_klien, 'nama_perusahaan' => 'PT Klien Eksisting Non-Demo']);

        // Exact non-duplicated record counts across all demo scenarios.
        $this->assertSame(5, TransaksiPengadaan::query()->count());
        $this->assertSame(5, Kontrak::query()->count());
        $this->assertSame(3, Invoice::query()->count());
        $this->assertSame(2, Pembayaran::query()->count());
        $this->assertSame(2, Kuitansi::query()->count());
        $this->assertSame(3, PurchaseOrder::query()->count());
        $this->assertSame(2, PenerimaanBarang::query()->count());
        $this->assertSame(1, Ketidaksesuaian::query()->count());
        $this->assertSame(1, TindakLanjut::query()->count());
        $this->assertSame(2, Pks::query()->count());
        $this->assertSame(1, PenempatanSdm::query()->count());

        // 1) Admin dashboard shows complete financial, operational, and workforce summaries.
        $adminRes = $this->actingAs($admin)->get(route('administrasi.index'))->assertOk();
        $adminDash = $adminRes->viewData('dashboard');

        $this->assertSame(5, $adminDash['kpis']['transaksi_total']);
        $this->assertSame(3, $adminDash['kpis']['transaksi_barang']);
        $this->assertSame(2, $adminDash['kpis']['transaksi_jasa']);
        $this->assertSame(3, $adminDash['kpis']['kontrak_valid']);
        $this->assertSame(1, $adminDash['kpis']['kontrak_diajukan']);
        $this->assertSame(1, $adminDash['kpis']['kontrak_ditolak']);
        $this->assertSame('50000000.00', $adminDash['financials']['nilai_kontrak_valid']);
        $this->assertSame('50000000.00', $adminDash['financials']['total_tagihan_invoice']);
        $this->assertSame('31960000.00', $adminDash['financials']['total_terbayar_invoice']);
        $this->assertSame('18040000.00', $adminDash['financials']['sisa_piutang_invoice']);
        $this->assertSame(1, $adminDash['kpis']['po_diterbitkan']);
        $this->assertSame(2, $adminDash['kpis']['po_diterima']);
        $this->assertSame(1, $adminDash['kpis']['ketidaksesuaian_terbuka']);
        $this->assertSame(1, $adminDash['kpis']['pks_menunggu_tanda_tangan']);
        $this->assertSame(1, $adminDash['kpis']['pks_ditandatangani']);
        $this->assertSame(1, $adminDash['kpis']['penempatan_berlangsung']);

        // 2) Director dashboard shows approval queue, financial monitoring, and active placement without mutation links.
        $directorRes = $this->actingAs($director)->get(route('direktur.index'))->assertOk();
        $directorDash = $directorRes->viewData('dashboard');
        $directorHtml = (string) $directorRes->getContent();

        $this->assertSame(1, $directorDash['kpis']['kontrak_menunggu_persetujuan']);
        $this->assertSame('GFM/KTR/DEMO/2026/904', $directorDash['lists']['pending_contract_approvals']->sole()->nomor_kontrak);
        $this->assertSame('50000000.00', $directorDash['financials']['nilai_kontrak_valid']);
        $this->assertSame(1, $directorDash['kpis']['penempatan_berlangsung']);
        $this->assertStringContainsString('Budi Demo Pratama', $directorHtml);
        $this->assertStringNotContainsString('/administrasi/', $directorHtml);

        // 3) Field Receiver dashboard shows operational POs/receipts/discrepancy with zero financial/workforce leakage.
        $fieldRes = $this->actingAs($field)->get(route('lapangan.index'))->assertOk();
        $fieldDash = $fieldRes->viewData('dashboard');
        $fieldHtml = (string) $fieldRes->getContent();

        $this->assertSame(1, $fieldDash['kpis']['po_perlu_diterima']);
        $this->assertSame(2, $fieldDash['kpis']['po_sudah_diterima']);
        $this->assertSame(2, $fieldDash['kpis']['penerimaan_total']);
        $this->assertSame(1, $fieldDash['kpis']['ketidaksesuaian_terbuka']);
        $this->assertStringContainsString('GFM/PO/2026/902', $fieldHtml);
        $this->assertStringContainsString('SJ-DEMO-901', $fieldHtml);
        $this->assertDoesNotMatchRegularExpression('/\bRp\s*\.?\s*[0-9]/i', $fieldHtml);
        foreach (['50.000.000', '18.040.000', 'Budi Demo Pratama', 'GFM/PKS/2026/901', 'GFM/INV/2026/901'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $fieldHtml);
        }
    }

    public function test_demo_seeder_fails_safely_without_partial_records_when_required_active_role_is_missing_or_inactive(): void
    {
        // Admin active, Director inactive, Field Receiver missing
        User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'username' => 'admin_only']);
        User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => false, 'username' => 'direktur_inactive']);

        try {
            $this->seed(DemoDataSeeder::class);
            $this->fail('Expected RuntimeException when required active role accounts are missing or inactive.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('direktur', $exception->getMessage());
            $this->assertStringContainsString('penerima_lapangan', $exception->getMessage());
        }

        // Zero user accounts created/modified and zero partial demo records or files persisted
        $this->assertSame(2, User::query()->count());
        $this->assertSame(0, Klien::query()->count());
        $this->assertSame(0, TransaksiPengadaan::query()->count());
        $this->assertSame(0, Kontrak::query()->count());
        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, PurchaseOrder::query()->count());
        $this->assertSame(0, Pks::query()->count());
        $this->assertSame(0, PenempatanSdm::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
