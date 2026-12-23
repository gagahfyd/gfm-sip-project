<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PksStatusLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_centralized_pks_status_labels_cover_all_statuses_with_title_capitalization(): void
    {
        $expected = [
            Pks::STATUS_DRAFT => 'Draft',
            Pks::STATUS_DIAJUKAN => 'Diajukan',
            Pks::STATUS_DITOLAK => 'Ditolak',
            Pks::STATUS_DISETUJUI => 'Disetujui',
            Pks::STATUS_MENUNGGU_TANDA_TANGAN => 'Menunggu Tanda Tangan',
            Pks::STATUS_DITANDATANGANI => 'Ditandatangani',
        ];

        $this->assertSame($expected, Pks::statusLabels());

        foreach ($expected as $raw => $label) {
            $this->assertSame($label, Pks::labelForStatus($raw));

            $pks = new Pks(['status_pks' => $raw]);
            $this->assertSame($label, $pks->statusLabel());
            $this->assertNotEmpty($pks->statusTone());
        }
    }

    public function test_admin_and_director_pks_index_detail_and_dashboard_render_capitalized_status_labels(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'total_harga_beli' => '18000000.00',
            'total_harga_jual' => '19800000.00',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Kerja',
            'posisi_tenaga_kerja' => 'Teknisi',
            'jumlah' => 6,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'harga_jual' => '3300000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        $records = [];
        foreach (Pks::statusLabels() as $index => $label) {
            $worker = TenagaKerja::create([
                'nama' => 'Pekerja '.$label,
                'keahlian' => 'Teknisi',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ]);

            $records[$index] = Pks::create([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_tenaga_kerja' => $worker->id_tenaga_kerja,
                'nomor_pks' => sprintf('GFM/PKS/2026/10%d', count($records) + 1),
                'tanggal_pembuatan' => '2026-12-08',
                'status_pks' => $index,
            ]);
        }

        // Admin & Director PKS index display all 6 Title Case labels
        foreach ([$admin, $director] as $actor) {
            $indexResponse = $this->actingAs($actor)->get(route('pks.index'))->assertOk();
            foreach (Pks::statusLabels() as $label) {
                $indexResponse->assertSee($label);
            }

            // Spot-check detail pages for diajukan, disetujui, and menunggu_tanda_tangan
            foreach ([
                Pks::STATUS_DIAJUKAN => 'Diajukan',
                Pks::STATUS_DISETUJUI => 'Disetujui',
                Pks::STATUS_MENUNGGU_TANDA_TANGAN => 'Menunggu Tanda Tangan',
            ] as $raw => $expectedLabel) {
                $this->actingAs($actor)
                    ->get(route('pks.show', $records[$raw]))
                    ->assertOk()
                    ->assertSee($expectedLabel)
                    ->assertDontSee('>'.$raw.'<', false);
            }
        }

        // Admin dashboard renders capitalized PKS labels in workforce attention list
        $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertSee('Draft')
            ->assertSee('Menunggu Tanda Tangan');
    }
}
