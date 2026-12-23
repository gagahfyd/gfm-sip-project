<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KontrakUiTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role): User
    {
        return User::factory()->withRole($role)->create(['status' => true]);
    }

    private function transaksi(User $admin, string $jenis = 'barang'): TransaksiPengadaan
    {
        return TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => $jenis,
            'nama_proyek' => 'Proyek Kontrak Uji',
        ]);
    }

    private function detailDenganVendor(TransaksiPengadaan $transaksi): DetailPengadaan
    {
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Semen Portland',
            'jumlah' => 3,
            'satuan' => 'sak',
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'harga_jual' => 110000,
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => Vendor::factory()->create([
                'nama_vendor' => 'CV Material Terpilih',
            ])->id_vendor,
            'tanggal_penawaran' => now()->toDateString(),
            'harga_penawaran' => 100000,
            'jumlah_ditawarkan' => 3,
            'estimasi_pengiriman' => 5,
            'keterangan' => null,
            'status_pemilihan' => 'dipilih',
        ]);

        return $detail;
    }

    public function test_valid_contract_preview_shows_two_decimal_rupiah_total(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = $this->transaksi($admin);
        $transaksi->total_harga_jual = '1250000.00';
        $transaksi->save();
        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Rp 1.250.000,00');
    }

    public function test_admin_sidebar_links_to_contract_index(): void
    {
        $admin = $this->user(UserRole::ADMIN);

        $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertSee('Kontrak')
            ->assertSee(route('administrasi.kontrak.index'), false);
    }

    public function test_director_sidebar_links_to_contract_review(): void
    {
        $director = $this->user(UserRole::DIREKTUR);

        $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertSee('Kontrak')
            ->assertSee(route('direktur.kontrak.index'), false);
    }

    public function test_field_staff_sidebar_has_no_contract_link(): void
    {
        $field = $this->user(UserRole::PENERIMA_LAPANGAN);

        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertDontSee(route('administrasi.kontrak.index'), false)
            ->assertDontSee(route('direktur.kontrak.index'), false);
    }

    public function test_transaction_detail_offers_contract_creation_then_viewing(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = $this->transaksi($admin);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('Buat Kontrak')
            ->assertSee(route('administrasi.kontrak.create', $transaksi), false);

        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('Lihat Kontrak')
            ->assertSee(route('administrasi.kontrak.show', $kontrak), false);
    }

    public function test_admin_create_page_shows_readiness_warning_for_incomplete_goods(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = $this->transaksi($admin);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Besi Beton',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.create', $transaksi))
            ->assertOk()
            ->assertSee('Pengajuan kontrak belum siap')
            ->assertSee('0 dari 1')
            ->assertSee('Buat Draft Kontrak')
            ->assertSee('Belum dipilih');
    }

    public function test_admin_create_page_shows_ready_goods_without_warning(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = $this->transaksi($admin);
        $this->detailDenganVendor($transaksi);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.create', $transaksi))
            ->assertOk()
            ->assertSee('1 dari 1')
            ->assertSee('CV Material Terpilih')
            ->assertDontSee('Pengajuan kontrak belum siap');
    }

    public function test_admin_actions_change_with_contract_status(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = $this->transaksi($admin);
        $this->detailDenganVendor($transaksi);

        $draft = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $draft))
            ->assertOk()
            ->assertSee('Ajukan ke Direktur')
            ->assertDontSee('Unggah dan Validasi Kontrak');

        $draft->update([
            'status_kontrak' => 'ditolak',
            'catatan_penolakan' => 'Jadwal pengiriman perlu diperjelas.',
        ]);

        $adminRejectedResponse = $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $draft))
            ->assertOk()
            ->assertSee('Kontrak Ditolak')
            ->assertSee('Ditolak')
            ->assertDontSee('Ditolak/Revisi')
            ->assertDontSee('Kembalikan ke Draft')
            ->assertDontSee('Revisi Kontrak')
            ->assertDontSee('Catatan penolakan sebelumnya')
            ->assertSee('Jadwal pengiriman perlu diperjelas.')
            ->assertSee('Perbaiki Data Transaksi')
            ->assertSee(route('administrasi.transaksi-pengadaan.show', $transaksi), false)
            ->assertSee('Ajukan Ulang ke Direktur')
            ->assertSee(route('administrasi.kontrak.ajukan', $draft), false);

        $this->assertSame(1, substr_count($adminRejectedResponse->getContent(), 'Jadwal pengiriman perlu diperjelas.'));

        $director = $this->user(UserRole::DIREKTUR);
        $directorRejectedResponse = $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $draft))
            ->assertOk()
            ->assertSee('Kontrak Ditolak')
            ->assertDontSee('Catatan penolakan sebelumnya')
            ->assertSee('Jadwal pengiriman perlu diperjelas.');

        $this->assertSame(1, substr_count($directorRejectedResponse->getContent(), 'Jadwal pengiriman perlu diperjelas.'));

        $draft->update(['status_kontrak' => 'disetujui', 'nomor_kontrak' => 'GFM/KTR/1/2026/001']);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $draft))
            ->assertOk()
            ->assertSee('Unggah dan Validasi Kontrak')
            ->assertDontSee('Ajukan ke Direktur');

        $draft->update([
            'status_kontrak' => 'valid',
            'file_kontrak' => 'kontrak/final.pdf',
            'tanggal_validasi' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $draft))
            ->assertOk()
            ->assertSee('Kontrak Valid')
            ->assertSee('Unduh dokumen kontrak')
            ->assertSee(route('administrasi.kontrak.dokumen', $draft), false);
    }

    public function test_director_review_actions_only_appear_while_submitted(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi($admin);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Setujui Kontrak')
            ->assertSee('Tolak Kontrak')
            ->assertSee(route('direktur.kontrak.setujui', $kontrak), false)
            ->assertSee(route('direktur.kontrak.tolak', $kontrak), false);

        $kontrak->update([
            'status_kontrak' => 'disetujui',
            'nomor_kontrak' => 'GFM/KTR/1/2026/001',
            'tanggal_persetujuan' => now()->toDateString(),
        ]);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Kontrak Disetujui')
            ->assertDontSee(route('direktur.kontrak.setujui', $kontrak), false)
            ->assertDontSee(route('direktur.kontrak.tolak', $kontrak), false);
    }

    public function test_contract_pages_have_no_placeholder_actions_or_em_dash_copy(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi($admin);
        $this->detailDenganVendor($transaksi);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $transaksiBaru = $this->transaksi($admin);
        $this->detailDenganVendor($transaksiBaru);

        $rejectedTransaksi = $this->transaksi($admin);
        $this->detailDenganVendor($rejectedTransaksi);
        $rejectedKontrak = Kontrak::factory()->ditolak('Mohon revisi.')->create([
            'id_transaksi' => $rejectedTransaksi->id_transaksi,
        ]);

        $pages = [
            [$admin, route('administrasi.kontrak.index')],
            [$admin, route('administrasi.kontrak.create', $transaksiBaru)],
            [$admin, route('administrasi.kontrak.show', $kontrak)],
            [$admin, route('administrasi.kontrak.show', $rejectedKontrak)],
            [$director, route('direktur.kontrak.index')],
            [$director, route('direktur.kontrak.show', $kontrak)],
            [$director, route('direktur.kontrak.show', $rejectedKontrak)],
        ];

        foreach ($pages as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertDontSee('href="#"', false)
                ->assertDontSee("\u{2014}", false);
        }
    }

    public function test_contract_tables_scroll_horizontally_on_small_screens(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = Kontrak::factory()->diajukan()->create([
            'id_transaksi' => $this->transaksi($admin)->id_transaksi,
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.index'))
            ->assertOk()
            ->assertSee('overflow-x-auto', false);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.index'))
            ->assertOk()
            ->assertSee('overflow-x-auto', false)
            ->assertSee('Tinjau');
    }

    public function test_contract_numbering_copy_reflects_draft_creation(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi($admin);
        $this->detailDenganVendor($transaksi);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.create', $transaksi))
            ->assertOk()
            ->assertSee('Nomor kontrak dibuat otomatis saat draft kontrak dibuat.')
            ->assertDontSee('saat Direktur menyetujui');

        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Nomor kontrak tetap sama setelah disetujui.')
            ->assertDontSee('Nomor kontrak dibuat otomatis saat kontrak disetujui');
    }

    public function test_transaction_list_hides_edit_action_only_when_contract_is_locked(): void
    {
        $admin = $this->user(UserRole::ADMIN);

        $tanpaKontrak = $this->transaksi($admin);
        $draftTransaksi = $this->transaksi($admin);
        Kontrak::factory()->create(['id_transaksi' => $draftTransaksi->id_transaksi, 'status_kontrak' => 'draft']);
        $ditolakTransaksi = $this->transaksi($admin);
        Kontrak::factory()->ditolak()->create(['id_transaksi' => $ditolakTransaksi->id_transaksi]);

        $lockedTransactions = [];

        foreach (['diajukan', 'disetujui', 'valid', 'dibatalkan'] as $status) {
            $trx = $this->transaksi($admin);
            Kontrak::factory()->create([
                'id_transaksi' => $trx->id_transaksi,
                'status_kontrak' => $status,
            ]);
            $lockedTransactions[] = $trx;
        }

        $indexResponse = $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index'))
            ->assertOk();

        foreach ([$tanpaKontrak, $draftTransaksi, $ditolakTransaksi] as $editable) {
            $indexResponse->assertSee(route('administrasi.transaksi-pengadaan.edit', $editable), false);
            $this->actingAs($admin)
                ->get(route('administrasi.transaksi-pengadaan.show', $editable))
                ->assertOk()
                ->assertSee(route('administrasi.transaksi-pengadaan.edit', $editable), false);
        }

        foreach ($lockedTransactions as $locked) {
            $indexResponse->assertDontSee(route('administrasi.transaksi-pengadaan.edit', $locked), false);
            $this->actingAs($admin)
                ->get(route('administrasi.transaksi-pengadaan.show', $locked))
                ->assertOk()
                ->assertDontSee(route('administrasi.transaksi-pengadaan.edit', $locked), false);
        }
    }

    public function test_contract_summary_displays_lunas_payment_schedule_for_admin_and_director(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
            'total_harga_jual' => '2500000.00',
        ]);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrak)],
            [$director, route('direktur.kontrak.show', $kontrak)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Jadwal Pembayaran')
                ->assertSee('Pelunasan (Lunas)')
                ->assertSee('Rp 2.500.000,00')
                ->assertSee('28/12/2026');
        }
    }

    public function test_contract_summary_displays_dp_lunas_payment_schedule_for_admin_and_director(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-10',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
            'total_harga_jual' => '33333333.00',
        ]);
        $kontrak = Kontrak::factory()->diajukan()->create(['id_transaksi' => $transaksi->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrak)],
            [$director, route('direktur.kontrak.show', $kontrak)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Jadwal Pembayaran')
                ->assertSee('DP + Lunas')
                ->assertSee('30.00%')
                ->assertSee('DP (30.00%)')
                ->assertSee('Rp 10.000.000,00')
                ->assertSee('10/12/2026')
                ->assertSee('Sisa Pelunasan')
                ->assertSee('Rp 23.333.333,00')
                ->assertSee('28/12/2026');
        }
    }

    public function test_contract_summary_handles_incomplete_payment_schedule_safely_without_guessing(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);

        $missingDp = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
            'total_harga_jual' => '1000000.00',
        ]);
        $kontrakMissingDp = Kontrak::factory()->diajukan()->create(['id_transaksi' => $missingDp->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrakMissingDp)],
            [$director, route('direktur.kontrak.show', $kontrakMissingDp)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Persentase DP belum diisi.')
                ->assertSee('Belum tersedia')
                ->assertDontSee('Rp 300.000,00');
        }

        $invalidScheme = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'total_harga_jual' => '1000000.00',
        ]);
        DB::table('transaksi_pengadaan')
            ->where('id_transaksi', $invalidScheme->id_transaksi)
            ->update(['skema_pembayaran' => 'lainnya']);
        $kontrakInvalidScheme = Kontrak::factory()->diajukan()->create(['id_transaksi' => $invalidScheme->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrakInvalidScheme)],
            [$director, route('direktur.kontrak.show', $kontrakInvalidScheme)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Data skema dan jadwal pembayaran pada transaksi ini belum lengkap.')
                ->assertDontSee('Pelunasan (Lunas)');
        }

        $zeroTotalMissingDpDate = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
            'total_harga_jual' => '0.00',
        ]);
        $kontrakZeroMissingDate = Kontrak::factory()->diajukan()->create(['id_transaksi' => $zeroTotalMissingDpDate->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrakZeroMissingDate)],
            [$director, route('direktur.kontrak.show', $kontrakZeroMissingDate)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Nominal DP dan sisa pelunasan tersedia setelah detail kebutuhan memiliki total harga jual.')
                ->assertSee('Tanggal jatuh tempo DP atau pelunasan belum lengkap pada transaksi pengadaan.')
                ->assertSee('Belum tersedia');
        }

        $zeroTotalInvalidOrder = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-28',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-10',
            'total_harga_jual' => '0.00',
        ]);
        $kontrakZeroInvalidOrder = Kontrak::factory()->diajukan()->create(['id_transaksi' => $zeroTotalInvalidOrder->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrakZeroInvalidOrder)],
            [$director, route('direktur.kontrak.show', $kontrakZeroInvalidOrder)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Tanggal jatuh tempo DP harus lebih awal daripada tanggal jatuh tempo pelunasan.');
        }

        $negativeRemainder = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '99.99',
            'tanggal_jatuh_tempo_dp' => '2026-12-10',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
            'total_harga_jual' => '1.99',
        ]);
        $kontrakNegativeRemainder = Kontrak::factory()->diajukan()->create(['id_transaksi' => $negativeRemainder->id_transaksi]);

        foreach ([
            [$admin, route('administrasi.kontrak.show', $kontrakNegativeRemainder)],
            [$director, route('direktur.kontrak.show', $kontrakNegativeRemainder)],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Nominal DP melebihi total transaksi setelah pembulatan.')
                ->assertDontSee('Sisa Pelunasan');
        }
    }

    public function test_historical_rejection_note_displays_previous_label_after_resubmission_or_approval(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi($admin);

        foreach (['diajukan', 'disetujui', 'valid'] as $status) {
            $kontrak = Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
                'catatan_penolakan' => 'Perbaiki spesifikasi lampiran.',
                'tanggal_pengajuan' => now()->toDateString(),
                'tanggal_persetujuan' => in_array($status, ['disetujui', 'valid'], true) ? now()->toDateString() : null,
                'tanggal_validasi' => $status === 'valid' ? now()->toDateString() : null,
            ]);

            foreach ([
                [$admin, route('administrasi.kontrak.show', $kontrak)],
                [$director, route('direktur.kontrak.show', $kontrak)],
            ] as [$user, $url]) {
                $response = $this->actingAs($user)
                    ->get($url)
                    ->assertOk()
                    ->assertSee('Catatan penolakan sebelumnya')
                    ->assertSee('Perbaiki spesifikasi lampiran.');

                $this->assertSame(1, substr_count($response->getContent(), 'Perbaiki spesifikasi lampiran.'));
            }

            $kontrak->delete();
        }
    }
}
