<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontrakWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
    }

    private function director(): User
    {
        return User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
    }

    private function transaksi(User $admin, string $jenis = 'barang', array $overrides = []): TransaksiPengadaan
    {
        return TransaksiPengadaan::factory()->create(array_merge([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => $jenis,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ], $overrides));
    }

    private function detail(TransaksiPengadaan $transaksi, array $overrides = []): DetailPengadaan
    {
        return DetailPengadaan::factory()->create(array_merge([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 2,
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'harga_jual' => 110000,
        ], $overrides));
    }

    private function pilihVendor(DetailPengadaan $detail, string $status = 'dipilih'): PenawaranVendor
    {
        return PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => Vendor::factory()->create()->id_vendor,
            'tanggal_penawaran' => now()->toDateString(),
            'harga_penawaran' => 100000,
            'jumlah_ditawarkan' => $detail->jumlah,
            'estimasi_pengiriman' => 7,
            'keterangan' => null,
            'status_pemilihan' => $status,
        ]);
    }

    private function pdf(string $name = 'kontrak.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF"
        );
    }

    public function test_admin_creates_draft_with_generated_contract_number(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $year = now()->year;

        $response = $this->actingAs($admin)
            ->post(route('administrasi.kontrak.store', $transaksi));

        $kontrak = Kontrak::query()->sole();

        $response->assertRedirect(route('administrasi.kontrak.show', $kontrak));
        $response->assertSessionHas('success', 'Draft kontrak berhasil dibuat.');
        $this->assertSame($transaksi->id_transaksi, $kontrak->id_transaksi);
        $this->assertSame("GFM/KTR/1/{$year}/001", $kontrak->nomor_kontrak);
        $this->assertSame('draft', $kontrak->status_kontrak);
        $this->assertNull($kontrak->tanggal_pengajuan);
        $this->assertNull($kontrak->tanggal_persetujuan);
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertNull($kontrak->file_kontrak);
        $this->assertNull($kontrak->catatan_penolakan);
    }

    public function test_contract_creation_returns_423_after_unique_retries_are_exhausted(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $attempts = 0;

        Kontrak::creating(function () use (&$attempts): void {
            $attempts++;

            throw new UniqueConstraintViolationException(
                'sqlite',
                'insert into "kontrak" ("nomor_kontrak") values (?)',
                ['GFM/KTR/1/2026/001'],
                new \PDOException('UNIQUE constraint failed: kontrak.nomor_kontrak')
            );
        });

        try {
            $this->actingAs($admin)
                ->post(route('administrasi.kontrak.store', $transaksi))
                ->assertStatus(423);

            $this->assertSame(5, $attempts);
            $this->assertDatabaseCount('kontrak', 0);
        } finally {
            Kontrak::flushEventListeners();
        }
    }

    public function test_contract_creation_does_not_hide_unexpected_exceptions(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);

        Kontrak::creating(function (): void {
            throw new \RuntimeException('Kesalahan tak terduga.');
        });

        try {
            $this->withoutExceptionHandling();
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Kesalahan tak terduga.');

            $this->actingAs($admin)
                ->post(route('administrasi.kontrak.store', $transaksi));
        } finally {
            Kontrak::flushEventListeners();
        }
    }

    public function test_transaction_cannot_have_two_contracts(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $existing = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.store', $transaksi))
            ->assertRedirect(route('administrasi.kontrak.show', $existing))
            ->assertSessionHas('error', 'Transaksi pengadaan ini sudah memiliki kontrak.');

        $this->assertDatabaseCount('kontrak', 1);
    }

    public function test_create_page_redirects_to_existing_contract(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $existing = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.create', $transaksi))
            ->assertRedirect(route('administrasi.kontrak.show', $existing));
    }

    public function test_admin_submits_barang_contract_with_one_selected_offer_per_detail(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $this->pilihVendor($detail);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak))
            ->assertSessionHas('success', 'Kontrak berhasil diajukan kepada Direktur.');

        $kontrak->refresh();
        $transaksi->refresh();

        $this->assertSame('diajukan', $kontrak->status_kontrak);
        $this->assertSame(now()->toDateString(), $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame('200000.00', $transaksi->total_harga_beli);
        $this->assertSame('220000.00', $transaksi->total_harga_jual);
    }

    public function test_admin_submits_jasa_contract_without_vendor_offers(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'jasa');
        $this->detail($transaksi, [
            'posisi_tenaga_kerja' => 'Teknisi',
            'jumlah' => 1,
            'harga_beli' => 500000,
            'persentase_markup' => 20,
            'harga_jual' => 600000,
        ]);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak))
            ->assertSessionHasNoErrors();

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
    }

    public function test_barang_submission_rejects_detail_without_selected_offer(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $this->detail($transaksi);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_barang_submission_rejects_detail_with_two_selected_offers(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $this->pilihVendor($detail);
        $this->pilihVendor($detail);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_barang_submission_rejects_when_any_detail_is_incomplete(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $ready = $this->detail($transaksi);
        $this->pilihVendor($ready);
        $this->detail($transaksi);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_contract_without_details_cannot_be_submitted(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'jasa');
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_only_draft_or_rejected_contract_can_be_submitted(): void
    {
        $admin = $this->admin();

        foreach (['diajukan', 'disetujui', 'valid', 'dibatalkan'] as $status) {
            $transaksi = $this->transaksi($admin, 'jasa');
            $this->detail($transaksi, [
                'posisi_tenaga_kerja' => 'Teknisi',
                'jumlah' => 1,
                'harga_beli' => 500000,
                'persentase_markup' => 20,
                'harga_jual' => 600000,
            ]);

            $kontrak = Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
            ]);

            $this->actingAs($admin)
                ->post(route('administrasi.kontrak.ajukan', $kontrak))
                ->assertStatus(423);

            $this->assertSame($status, $kontrak->refresh()->status_kontrak);
        }
    }

    public function test_rejected_contract_stays_ditolak_during_source_edits_and_can_be_resubmitted_directly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00', 'Asia/Jakarta'));

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'barang', [
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
        ]);
        $detail = $this->detail($transaksi);
        $offer = $this->pilihVendor($detail);
        $unselectedOffer = $this->pilihVendor($detail, 'tidak_dipilih');
        $kontrak = Kontrak::factory()->ditolak('Harga dan jadwal perlu disesuaikan.')
            ->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'tanggal_pengajuan' => '2026-12-01',
            ]);
        $originalId = $kontrak->id_kontrak;
        $nomorKontrak = $kontrak->nomor_kontrak;

        // 1. Admin edits transaction header & payment schedule while contract is ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), [
                'id_klien' => $transaksi->id_klien,
                'tanggal_transaksi' => '2026-12-02',
                'nama_proyek' => 'Proyek Revisi Kontrak',
                'jenis_pengadaan' => 'barang',
                'deskripsi' => 'Revisi sesuai catatan Direktur.',
                'status_transaksi' => 'draft',
                'skema_pembayaran' => 'dp_lunas',
                'persentase_dp' => '30.00',
                'tanggal_jatuh_tempo_dp' => '2026-12-15',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            ])
            ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));

        // 2. Admin edits detail procurement (markup) while contract is ditolak
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), [
                'nama_kebutuhan' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah' => $detail->jumlah,
                'satuan' => $detail->satuan,
                'harga_beli' => $detail->harga_beli,
                'persentase_markup' => '20.00',
                'keterangan' => 'Markup disesuaikan.',
            ])
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        // 3. Admin edits selected vendor offer while contract is ditolak
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $offer]), [
                'id_vendor' => $offer->id_vendor,
                'tanggal_penawaran' => '2026-12-05',
                'harga_penawaran' => '150000.00',
                'jumlah_ditawarkan' => $detail->jumlah,
                'estimasi_pengiriman' => '5 hari kerja',
                'keterangan' => 'Harga penawaran terbaru.',
            ])
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $kontrak->refresh();
        $transaksi->refresh();

        // Status stays ditolak and tanggal_pengajuan has not updated during edits
        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame('2026-12-01', $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame('300000.00', $transaksi->total_harga_beli);
        $this->assertSame('360000.00', $transaksi->total_harga_jual);
        $this->assertSame('dp_lunas', $transaksi->skema_pembayaran);

        // 4. Admin resubmits directly from ditolak -> diajukan
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak))
            ->assertSessionHas('success', 'Kontrak berhasil diajukan ulang kepada Direktur.');

        $kontrak->refresh();

        $this->assertSame($originalId, $kontrak->id_kontrak);
        $this->assertSame('diajukan', $kontrak->status_kontrak);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame('Harga dan jadwal perlu disesuaikan.', $kontrak->catatan_penolakan);
        $this->assertSame('2026-12-05', $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame('dipilih', $offer->refresh()->status_pemilihan);
        $this->assertTrue($kontrak->isLocked());

        // 5. All source mutation routes are locked again after resubmission
        $this->assertAllSourceMutationsLocked($admin, $transaksi, $detail, $offer, $unselectedOffer);
        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
        $this->assertDatabaseHas('penawaran_vendor', ['id_penawaran' => $unselectedOffer->id_penawaran]);
    }

    public function test_rejected_contract_with_prior_approval_stays_unlocked_and_can_be_resubmitted(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $this->pilihVendor($detail);
        $nomorKontrak = 'GFM/KTR/1/2026/001';
        $approvedAt = now()->toDateString();
        $kontrak = Kontrak::factory()->disetujui($nomorKontrak)->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        $kontrak->update([
            'status_kontrak' => 'ditolak',
            'catatan_penolakan' => 'Dokumen perlu diperbaiki.',
        ]);

        $kontrak->refresh();

        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame($approvedAt, $kontrak->tanggal_persetujuan?->toDateString());
        $this->assertFalse($kontrak->hasPermanentPricingLock());
        $this->assertFalse($kontrak->isLocked());

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $kontrak->refresh();

        $this->assertSame('diajukan', $kontrak->status_kontrak);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame('Dokumen perlu diperbaiki.', $kontrak->catatan_penolakan);
    }

    public function test_rejected_contract_resubmission_still_validates_readiness_and_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'barang');
        $this->detail($transaksi); // missing selected vendor offer
        $kontrak = Kontrak::factory()->ditolak('Vendor belum dipilih.')
            ->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'tanggal_pengajuan' => '2026-12-01',
            ]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $kontrak->refresh();

        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame('2026-12-01', $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame('Vendor belum dipilih.', $kontrak->catatan_penolakan);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
    }

    public function test_rejected_contract_resubmission_rolls_back_all_changes_when_payment_schedule_is_invalid(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00', 'Asia/Jakarta'));

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'jasa', [
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '99.99',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'total_harga_beli' => '500.00',
            'total_harga_jual' => '600.00',
        ]);
        $this->detail($transaksi, [
            'posisi_tenaga_kerja' => 'Teknisi',
            'jumlah' => 1,
            'harga_beli' => '1.99',
            'persentase_markup' => '0.00',
            'harga_jual' => '1.99',
        ]);
        $kontrak = Kontrak::factory()->ditolak('Jadwal pembayaran belum valid.')
            ->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'tanggal_pengajuan' => '2026-12-01',
            ]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame('2026-12-01', $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame('500.00', $transaksi->total_harga_beli);
        $this->assertSame('600.00', $transaksi->total_harga_jual);

        Carbon::setTestNow(Carbon::parse('2026-12-08 11:00:00', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $kontrak->refresh();
        $transaksi->refresh();

        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame('2026-12-01', $kontrak->tanggal_pengajuan?->toDateString());
        $this->assertSame('Jadwal pembayaran belum valid.', $kontrak->catatan_penolakan);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame('500.00', $transaksi->total_harga_beli);
        $this->assertSame('600.00', $transaksi->total_harga_jual);
    }

    public function test_source_mutations_are_locked_for_submitted_approved_valid_and_cancelled_contracts(): void
    {
        $admin = $this->admin();

        foreach (['diajukan', 'disetujui', 'valid', 'dibatalkan'] as $status) {
            $transaksi = $this->transaksi($admin, 'barang');
            $detail = $this->detail($transaksi);
            $selectedOffer = $this->pilihVendor($detail, 'dipilih');
            $unselectedOffer = $this->pilihVendor($detail, 'tidak_dipilih');
            Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
            ]);

            $this->assertAllSourceMutationsLocked($admin, $transaksi, $detail, $selectedOffer, $unselectedOffer);
            $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
            $this->assertDatabaseHas('penawaran_vendor', ['id_penawaran' => $unselectedOffer->id_penawaran]);
        }
    }

    private function assertAllSourceMutationsLocked(
        User $admin,
        TransaksiPengadaan $transaksi,
        DetailPengadaan $detail,
        PenawaranVendor $selectedOffer,
        PenawaranVendor $unselectedOffer,
    ): void {
        $transaksiSnapshot = $transaksi->fresh();
        $detailSnapshot = $detail->fresh();
        $selectedSnapshot = $selectedOffer->fresh();
        $unselectedSnapshot = $unselectedOffer->fresh();

        $this->assertNotNull($transaksiSnapshot);
        $this->assertNotNull($detailSnapshot);
        $this->assertNotNull($selectedSnapshot);
        $this->assertNotNull($unselectedSnapshot);

        $detailCountBefore = DetailPengadaan::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->count();
        $offerCountBefore = PenawaranVendor::query()
            ->where('id_detail_pengadaan', $detail->id_detail_pengadaan)
            ->count();

        // 1. transaksi-pengadaan.update
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), [
                'id_klien' => $transaksi->id_klien,
                'tanggal_transaksi' => '2026-12-01',
                'nama_proyek' => 'Tidak Boleh Ubah',
                'jenis_pengadaan' => $transaksi->jenis_pengadaan,
                'status_transaksi' => 'draft',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            ])
            ->assertStatus(423);

        $transaksiAfterUpdate = $transaksi->fresh();
        $this->assertSame($transaksiSnapshot->nama_proyek, $transaksiAfterUpdate->nama_proyek);
        $this->assertSame($transaksiSnapshot->skema_pembayaran, $transaksiAfterUpdate->skema_pembayaran);
        $this->assertSame(
            $transaksiSnapshot->tanggal_jatuh_tempo_pelunasan?->toDateString(),
            $transaksiAfterUpdate->tanggal_jatuh_tempo_pelunasan?->toDateString()
        );

        // 2. detail-pengadaan.update
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), [
                'nama_kebutuhan' => 'Tidak Boleh Ubah',
                'spesifikasi' => 'Spesifikasi terlarang',
                'jumlah' => $detail->jumlah,
                'satuan' => 'box',
                'harga_beli' => $detail->harga_beli,
                'persentase_markup' => '25.00',
            ])
            ->assertStatus(423);

        $detailAfterUpdate = $detail->fresh();
        $this->assertSame($detailSnapshot->nama_kebutuhan, $detailAfterUpdate->nama_kebutuhan);
        $this->assertSame($detailSnapshot->spesifikasi, $detailAfterUpdate->spesifikasi);
        $this->assertSame($detailSnapshot->jumlah, $detailAfterUpdate->jumlah);
        $this->assertSame($detailSnapshot->satuan, $detailAfterUpdate->satuan);
        $this->assertSame($detailSnapshot->harga_beli, $detailAfterUpdate->harga_beli);
        $this->assertSame($detailSnapshot->persentase_markup, $detailAfterUpdate->persentase_markup);
        $this->assertSame($detailSnapshot->harga_jual, $detailAfterUpdate->harga_jual);

        // 3. detail-pengadaan.store
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Detail Baru Terkunci',
                'jumlah' => 1,
                'satuan' => 'unit',
                'harga_beli' => '10000.00',
                'persentase_markup' => '10.00',
            ])
            ->assertStatus(423);

        $this->assertSame(
            $detailCountBefore,
            DetailPengadaan::query()->where('id_transaksi', $transaksi->id_transaksi)->count()
        );

        // 4. detail-pengadaan.destroy
        $this->actingAs($admin)
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]))
            ->assertStatus(423);

        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
        $this->assertSame(
            $detailCountBefore,
            DetailPengadaan::query()->where('id_transaksi', $transaksi->id_transaksi)->count()
        );

        // 5. penawaran-vendor.update
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $selectedOffer]), [
                'id_vendor' => $selectedOffer->id_vendor,
                'tanggal_penawaran' => '2026-12-05',
                'harga_penawaran' => '120000.00',
                'jumlah_ditawarkan' => $detail->jumlah,
                'keterangan' => 'Keterangan terlarang',
            ])
            ->assertStatus(423);

        $selectedAfterUpdate = $selectedOffer->fresh();
        $this->assertSame($selectedSnapshot->id_vendor, $selectedAfterUpdate->id_vendor);
        $this->assertSame($selectedSnapshot->harga_penawaran, $selectedAfterUpdate->harga_penawaran);
        $this->assertSame($selectedSnapshot->keterangan, $selectedAfterUpdate->keterangan);
        $this->assertSame($selectedSnapshot->status_pemilihan, $selectedAfterUpdate->status_pemilihan);
        $this->assertSame($detailSnapshot->harga_beli, $detail->fresh()->harga_beli);

        // 6. penawaran-vendor.store
        $newVendor = Vendor::factory()->create();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $newVendor->id_vendor,
                'tanggal_penawaran' => '2026-12-05',
                'harga_penawaran' => '95000.00',
                'jumlah_ditawarkan' => $detail->jumlah,
            ])
            ->assertStatus(423);

        $this->assertSame(
            $offerCountBefore,
            PenawaranVendor::query()->where('id_detail_pengadaan', $detail->id_detail_pengadaan)->count()
        );

        // 7. penawaran-vendor.destroy
        $this->actingAs($admin)
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $unselectedOffer]))
            ->assertStatus(423);

        $this->assertDatabaseHas('penawaran_vendor', ['id_penawaran' => $unselectedOffer->id_penawaran]);
        $this->assertSame(
            $offerCountBefore,
            PenawaranVendor::query()->where('id_detail_pengadaan', $detail->id_detail_pengadaan)->count()
        );

        // 8. penawaran-vendor.pilih
        $this->actingAs($admin)
            ->patch(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $unselectedOffer]))
            ->assertStatus(423);

        $this->assertSame($selectedSnapshot->status_pemilihan, $selectedOffer->fresh()->status_pemilihan);
        $this->assertSame($unselectedSnapshot->status_pemilihan, $unselectedOffer->fresh()->status_pemilihan);
        $this->assertSame($detailSnapshot->harga_beli, $detail->fresh()->harga_beli);
        $this->assertSame($detailSnapshot->harga_jual, $detail->fresh()->harga_jual);
    }

    public function test_legacy_contract_revision_route_is_removed(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->ditolak()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->assertFalse(Route::has('administrasi.kontrak.revisi'));

        $this->actingAs($admin)
            ->post("/administrasi/kontrak/{$kontrak->id_kontrak}/revisi")
            ->assertNotFound();
    }

    public function test_director_approval_keeps_contract_number_and_records_approval(): void
    {
        $admin = $this->admin();
        $director = $this->director();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->actingAs($director)
            ->post(route('direktur.kontrak.setujui', $kontrak))
            ->assertRedirect(route('direktur.kontrak.show', $kontrak))
            ->assertSessionHas('success');

        $kontrak->refresh();

        $this->assertSame('disetujui', $kontrak->status_kontrak);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertSame($director->id_pengguna, $kontrak->id_pengguna);
        $this->assertSame(now()->toDateString(), $kontrak->tanggal_persetujuan?->toDateString());
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertNull($kontrak->file_kontrak);
    }

    public function test_admin_contract_creation_uses_service_code_for_jasa(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, 'jasa');
        $year = now()->year;

        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi));

        $kontrak = Kontrak::query()->sole();

        $this->assertSame("GFM/KTR/2/{$year}/001", $kontrak->nomor_kontrak);
    }

    public function test_contract_numbers_are_sequential_per_type_and_year(): void
    {
        $admin = $this->admin();
        $year = now()->year;
        $barangSatu = $this->transaksi($admin);
        $barangDua = $this->transaksi($admin);
        $jasa = $this->transaksi($admin, 'jasa');

        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $barangSatu));
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $barangDua));
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $jasa));

        $numbers = Kontrak::query()->pluck('nomor_kontrak', 'id_transaksi');

        $this->assertSame("GFM/KTR/1/{$year}/001", $numbers[$barangSatu->id_transaksi]);
        $this->assertSame("GFM/KTR/1/{$year}/002", $numbers[$barangDua->id_transaksi]);
        $this->assertSame("GFM/KTR/2/{$year}/001", $numbers[$jasa->id_transaksi]);
    }

    public function test_sequence_resets_for_the_new_creation_year(): void
    {
        $admin = $this->admin();

        Kontrak::factory()->disetujui('GFM/KTR/1/2026/001')->create([
            'id_transaksi' => $this->transaksi($admin)->id_transaksi,
        ]);

        $this->travelTo('2027-01-02');
        $transaksi = $this->transaksi($admin);
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi));
        $baru = Kontrak::query()->where('id_transaksi', $transaksi->id_transaksi)->firstOrFail();
        $this->travelBack();

        $this->assertSame('GFM/KTR/1/2027/001', $baru->nomor_kontrak);
    }

    public function test_creation_uses_indonesian_year_just_after_new_year(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);

        $this->travelTo(Carbon::create(2027, 1, 1, 0, 30, 0, 'Asia/Jakarta'));
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi));
        $kontrak = Kontrak::query()->sole();
        $this->travelBack();

        $this->assertSame('GFM/KTR/1/2027/001', $kontrak->nomor_kontrak);
        $this->assertSame('draft', $kontrak->status_kontrak);
        $this->assertNull($kontrak->tanggal_persetujuan);
    }

    public function test_creation_uses_indonesian_year_just_before_new_year(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);

        $this->travelTo(Carbon::create(2026, 12, 31, 23, 30, 0, 'Asia/Jakarta'));
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi));
        $kontrak = Kontrak::query()->sole();
        $this->travelBack();

        $this->assertSame('GFM/KTR/1/2026/001', $kontrak->nomor_kontrak);
        $this->assertSame('draft', $kontrak->status_kontrak);
        $this->assertNull($kontrak->tanggal_persetujuan);
    }

    public function test_only_submitted_contract_can_be_approved(): void
    {
        $admin = $this->admin();
        $director = $this->director();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->actingAs($director)
            ->post(route('direktur.kontrak.setujui', $kontrak))
            ->assertStatus(423);

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
    }

    public function test_approval_does_not_change_prices_markup_or_totals(): void
    {
        $admin = $this->admin();
        $director = $this->director();
        $transaksi = $this->transaksi($admin, 'barang', [
            'total_harga_beli' => '1234.56',
            'total_harga_jual' => '2345.67',
        ]);
        $detail = $this->detail($transaksi);
        $this->pilihVendor($detail);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($director)->post(route('direktur.kontrak.setujui', $kontrak));

        $detail->refresh();
        $transaksi->refresh();

        $this->assertSame('100000.00', $detail->harga_beli);
        $this->assertSame('10.00', $detail->persentase_markup);
        $this->assertSame('110000.00', $detail->harga_jual);
        $this->assertSame('1234.56', $transaksi->total_harga_beli);
        $this->assertSame('2345.67', $transaksi->total_harga_jual);
    }

    public function test_director_rejection_requires_reason_and_stores_it(): void
    {
        $admin = $this->admin();
        $director = $this->director();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);
        $nomorKontrak = $kontrak->nomor_kontrak;
        $kontrak->update(['id_pengguna' => $director->id_pengguna, 'tanggal_persetujuan' => now()]);

        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak))
            ->assertSessionHasErrors('catatan_penolakan');

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);

        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => '  Harga jual belum sesuai kesepakatan.  ',
            ])
            ->assertRedirect(route('direktur.kontrak.show', $kontrak))
            ->assertSessionHas('success');

        $kontrak->refresh();

        $this->assertSame('ditolak', $kontrak->status_kontrak);
        $this->assertSame('Harga jual belum sesuai kesepakatan.', $kontrak->catatan_penolakan);
        $this->assertNull($kontrak->id_pengguna);
        $this->assertNull($kontrak->tanggal_persetujuan);
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
    }

    public function test_contract_cannot_be_rejected_when_not_submitted(): void
    {
        $admin = $this->admin();
        $director = $this->director();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => 'Tidak dapat ditolak dari Draft.',
            ])
            ->assertStatus(423);

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_admin_uploads_signed_document_to_make_contract_valid(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->disetujui()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'file_kontrak' => null,
            'tanggal_validasi' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => $this->pdf(),
            ])
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak))
            ->assertSessionHas('success');

        $kontrak->refresh();

        $this->assertSame('valid', $kontrak->status_kontrak);
        $this->assertSame(now()->toDateString(), $kontrak->tanggal_validasi?->toDateString());
        $this->assertIsString($kontrak->file_kontrak);
        $this->assertStringStartsWith('kontrak/', $kontrak->file_kontrak);
        Storage::disk('local')->assertExists($kontrak->file_kontrak);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.dokumen', $kontrak))
            ->assertOk()
            ->assertDownload(basename($kontrak->file_kontrak));
    }

    public function test_signed_document_cannot_be_uploaded_before_approval(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => $this->pdf(),
            ])
            ->assertStatus(423);

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
        $this->assertNull($kontrak->file_kontrak);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_signed_document_upload_rejects_non_allowed_file_and_leaves_state_unchanged(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->disetujui()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'file_kontrak' => null,
            'tanggal_validasi' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->createWithContent('kontrak.txt', 'bukan dokumen kontrak'),
            ])
            ->assertSessionHasErrors('file_kontrak');

        $kontrak->refresh();

        $this->assertSame('disetujui', $kontrak->status_kontrak);
        $this->assertNull($kontrak->file_kontrak);
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_signed_document_upload_rejects_file_over_ten_megabytes(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->disetujui()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'file_kontrak' => null,
            'tanggal_validasi' => null,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'kontrak-besar.pdf',
            "%PDF-1.4\n".str_repeat('0', (10240 * 1024) + 1)
        );

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => $file,
            ])
            ->assertSessionHasErrors('file_kontrak');

        $this->assertSame('disetujui', $kontrak->refresh()->status_kontrak);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_contract_cannot_be_uploaded_again_once_valid(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->disetujui()->create(['id_transaksi' => $transaksi->id_transaksi]);
        $kontrak->update([
            'status_kontrak' => 'valid',
            'file_kontrak' => 'kontrak/lama.pdf',
            'tanggal_validasi' => now()->toDateString(),
        ]);
        Storage::disk('local')->put('kontrak/lama.pdf', 'dokumen lama');

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => $this->pdf(),
            ])
            ->assertStatus(423);

        $this->assertSame('kontrak/lama.pdf', $kontrak->refresh()->file_kontrak);
        $this->assertSame(['kontrak/lama.pdf'], Storage::disk('local')->allFiles());
    }
}
