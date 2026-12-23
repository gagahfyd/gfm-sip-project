<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Procurement\TransactionNumberGenerator;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransaksiPaymentScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->withRole(UserRole::ADMIN)->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'id_klien' => Klien::factory()->create()->id_klien,
            'tanggal_transaksi' => '2026-12-01',
            'nama_proyek' => 'Pengadaan Perangkat Kantor',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Kebutuhan perangkat kantor cabang.',
            'status_transaksi' => 'draft',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
        ], $overrides);
    }

    public function test_new_transaction_gets_created_at_and_number_from_backend(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:30:00', 'Asia/Jakarta'));
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.store'),
            $this->payload([
                'nomor_transaksi' => 'GFM/TRX/2027/999',
                'created_at' => '2030-01-01 00:00:00',
            ]),
        );

        $transaksi = TransaksiPengadaan::query()->latest('id_transaksi')->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        $this->assertSame('GFM/TRX/2027/001', $transaksi->nomor_transaksi);
        $this->assertSame('2027-01-01 00:30:00', $transaksi->created_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => 'GFM/TRX/2027/001',
        ]);
    }

    public function test_created_at_and_number_do_not_change_on_update(): void
    {
        $admin = $this->admin();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-LAMA-01',
            'created_at' => '2026-01-02 03:04:05',
        ]);

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
                'id_klien' => $transaksi->id_klien,
                'nomor_transaksi' => 'GFM/TRX/2026/999',
                'created_at' => '2030-01-01 00:00:00',
                'nama_proyek' => 'Nama Proyek Baru',
            ]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));

        $transaksi->refresh();

        $this->assertSame('TRX-LAMA-01', $transaksi->nomor_transaksi);
        $this->assertSame('2026-01-02 03:04:05', $transaksi->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('Nama Proyek Baru', $transaksi->nama_proyek);
    }

    public function test_model_automatically_sets_created_at_in_jakarta_timezone_when_missing(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:30:00', 'Asia/Jakarta'));

        $transaksi = TransaksiPengadaan::factory()->make([
            'created_at' => null,
        ]);
        $transaksi->nomor_transaksi = 'GFM/TRX/2027/001';
        $transaksi->save();

        $transaksi->refresh();

        $this->assertNotNull($transaksi->created_at);
        $this->assertSame('2027-01-01 00:30:00', $transaksi->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_created_at_and_nomor_transaksi_are_immutable_after_creation(): void
    {
        $transaksi = TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2026/010',
            'created_at' => '2026-12-05 10:00:00',
        ]);

        try {
            $transaksi->created_at = '2027-01-01 00:00:00';
            $transaksi->save();
            $this->fail('Expected LogicException when modifying created_at.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('Waktu pembuatan transaksi tidak dapat diubah', $exception->getMessage());
        }

        $transaksi->refresh();
        $this->assertSame('2026-12-05 10:00:00', $transaksi->created_at->format('Y-m-d H:i:s'));

        try {
            $transaksi->nomor_transaksi = 'GFM/TRX/2026/999';
            $transaksi->save();
            $this->fail('Expected LogicException when modifying nomor_transaksi.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('Nomor transaksi tidak dapat diubah', $exception->getMessage());
        }

        $this->assertSame('GFM/TRX/2026/010', $transaksi->refresh()->nomor_transaksi);
    }

    #[DataProvider('nullRequiredB3Columns')]
    public function test_database_rejects_null_for_required_b3_columns(string $column): void
    {
        $admin = $this->admin();
        $klien = Klien::factory()->create();

        $row = [
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/777',
            'created_at' => '2026-12-05 10:00:00',
            'tanggal_transaksi' => '2026-12-05',
            'nama_proyek' => 'Uji NOT NULL DB',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => null,
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ];
        $row[$column] = null;

        try {
            DB::table('transaksi_pengadaan')->insert($row);
            $this->fail("Expected QueryException when inserting NULL into {$column}.");
        } catch (QueryException) {
            $this->assertSame(0, TransaksiPengadaan::query()->count());
        }
    }

    public static function nullRequiredB3Columns(): array
    {
        return [
            'created_at' => ['created_at'],
            'skema_pembayaran' => ['skema_pembayaran'],
            'tanggal_jatuh_tempo_pelunasan' => ['tanggal_jatuh_tempo_pelunasan'],
        ];
    }

    public function test_sequence_resets_per_jakarta_year_and_keeps_existing_suffixes(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:05', 'Asia/Jakarta'));
        $admin = $this->admin();

        TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2026/999',
            'created_at' => '2026-12-31 23:59:59',
        ]);
        TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2027/004',
            'created_at' => '2027-01-01 00:00:01',
        ]);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.store'),
            $this->payload(),
        )->assertRedirect();

        $this->assertDatabaseHas('transaksi_pengadaan', ['nomor_transaksi' => 'GFM/TRX/2027/005']);
    }

    public function test_sequence_supports_number_1000_and_pads_to_three_digits(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:00:00', 'Asia/Jakarta'));
        $admin = $this->admin();

        TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2026/999',
            'created_at' => '2026-12-31 22:00:00',
        ]);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.store'),
            $this->payload(),
        )->assertRedirect();

        $this->assertDatabaseHas('transaksi_pengadaan', ['nomor_transaksi' => 'GFM/TRX/2026/1000']);
    }

    public function test_number_collision_is_retried_with_next_sequence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        $admin = $this->admin();
        $existing = TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2026/001',
            'created_at' => '2026-12-05 09:00:00',
        ]);

        $this->mock(TransactionNumberGenerator::class)
            ->shouldReceive('withYearLock')
            ->once()
            ->andReturnUsing(fn (int $year, Closure $callback) => $callback())
            ->shouldReceive('next')
            ->twice()
            ->with(2026)
            ->andReturn('GFM/TRX/2026/001', 'GFM/TRX/2026/002');

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.store'),
            $this->payload(),
        )->assertRedirect();

        $created = TransaksiPengadaan::query()
            ->where('id_transaksi', '!=', $existing->id_transaksi)
            ->firstOrFail();

        $this->assertSame('GFM/TRX/2026/002', $created->nomor_transaksi);
    }

    public function test_number_generation_stops_after_retry_exhaustion(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        $admin = $this->admin();
        TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'GFM/TRX/2026/001',
            'created_at' => '2026-12-05 09:00:00',
        ]);

        $this->mock(TransactionNumberGenerator::class)
            ->shouldReceive('withYearLock')
            ->once()
            ->andReturnUsing(fn (int $year, Closure $callback) => $callback())
            ->shouldReceive('next')
            ->times(5)
            ->with(2026)
            ->andReturn('GFM/TRX/2026/001');

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload())
            ->assertStatus(423);

        $this->assertSame(1, TransaksiPengadaan::query()->count());
    }

    public function test_nomor_transaksi_is_not_mass_assignable(): void
    {
        $transaksi = TransaksiPengadaan::factory()->create([
            'nomor_transaksi' => 'TRX-ASLI-01',
        ]);

        $transaksi->fill(['nomor_transaksi' => 'TRX-PALSU-01'])->save();

        $this->assertSame('TRX-ASLI-01', $transaksi->refresh()->nomor_transaksi);
    }

    #[DataProvider('missingNewTransactionFields')]
    public function test_new_transaction_rejects_missing_required_fields(string $field): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Transaksi baru tidak lengkap');

        TransaksiPengadaan::factory()->make([$field => null])->save();
    }

    public static function missingNewTransactionFields(): array
    {
        return [
            'nomor transaksi' => ['nomor_transaksi'],
            'skema pembayaran' => ['skema_pembayaran'],
            'jatuh tempo pelunasan' => ['tanggal_jatuh_tempo_pelunasan'],
        ];
    }

    public function test_update_cannot_change_data_after_contract_is_locked(): void
    {
        $admin = $this->admin();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nama_proyek' => 'Nama Proyek Asli',
        ]);
        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'diajukan',
        ]);

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
                'id_klien' => $transaksi->id_klien,
                'nama_proyek' => 'Nama Proyek Berubah',
            ]))
            ->assertStatus(423);

        $this->assertSame('Nama Proyek Asli', $transaksi->refresh()->nama_proyek);
    }

    public function test_dp_schedule_is_persisted_and_lunas_has_no_dp_fields(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        $admin = $this->admin();
        $klien = Klien::factory()->create();

        $this->actingAs($admin)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
            'id_klien' => $klien->id_klien,
        ]))->assertRedirect();

        $this->actingAs($admin)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
            'id_klien' => $klien->id_klien,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
        ]))->assertRedirect();

        $lunas = TransaksiPengadaan::where('nomor_transaksi', 'GFM/TRX/2026/001')->firstOrFail();
        $dp = TransaksiPengadaan::where('nomor_transaksi', 'GFM/TRX/2026/002')->firstOrFail();

        $this->assertSame('lunas', $lunas->skema_pembayaran);
        $this->assertNull($lunas->persentase_dp);
        $this->assertNull($lunas->tanggal_jatuh_tempo_dp);
        $this->assertSame('2026-12-31', $lunas->tanggal_jatuh_tempo_pelunasan?->toDateString());

        $this->assertSame('dp_lunas', $dp->skema_pembayaran);
        $this->assertSame('30.00', $dp->persentase_dp);
        $this->assertSame('2026-12-15', $dp->tanggal_jatuh_tempo_dp?->toDateString());
        $this->assertSame('2026-12-31', $dp->tanggal_jatuh_tempo_pelunasan?->toDateString());
    }

    public function test_dp_fields_are_required_and_rounded_schedule_rules_are_enforced(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                'skema_pembayaran' => 'dp_lunas',
            ]))
            ->assertSessionHasErrors(['persentase_dp', 'tanggal_jatuh_tempo_dp']);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                'skema_pembayaran' => 'dp_lunas',
                'persentase_dp' => '30.00',
                'tanggal_jatuh_tempo_dp' => '2026-12-31',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            ]))
            ->assertSessionHasErrors('tanggal_jatuh_tempo_dp');

        foreach (['0', '100', '30.001'] as $percentage) {
            $this->actingAs($admin)
                ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                    'skema_pembayaran' => 'dp_lunas',
                    'persentase_dp' => $percentage,
                    'tanggal_jatuh_tempo_dp' => '2026-12-15',
                ]))
                ->assertSessionHasErrors('persentase_dp');
        }

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                'skema_pembayaran' => 'lunas',
                'persentase_dp' => '30.00',
            ]))
            ->assertSessionHasErrors('skema_pembayaran');

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                'tanggal_jatuh_tempo_pelunasan' => '',
            ]))
            ->assertSessionHasErrors('tanggal_jatuh_tempo_pelunasan');
    }

    public function test_schedule_is_editable_before_submission_and_locked_after_submission(): void
    {
        $admin = $this->admin();

        foreach (['draft', 'ditolak'] as $status) {
            $transaksi = TransaksiPengadaan::factory()->create(['id_pengguna' => $admin->id_pengguna]);
            Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
            ]);

            $this->actingAs($admin)
                ->get(route('administrasi.transaksi-pengadaan.edit', $transaksi))
                ->assertOk();
            $this->actingAs($admin)
                ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
                    'id_klien' => $transaksi->id_klien,
                    'skema_pembayaran' => 'dp_lunas',
                    'persentase_dp' => '30.00',
                    'tanggal_jatuh_tempo_dp' => '2026-12-15',
                ]))
                ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        }

        foreach (['diajukan', 'disetujui', 'valid', 'dibatalkan'] as $status) {
            $transaksi = TransaksiPengadaan::factory()->create(['id_pengguna' => $admin->id_pengguna]);
            Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $status,
            ]);

            $this->actingAs($admin)
                ->get(route('administrasi.transaksi-pengadaan.edit', $transaksi))
                ->assertStatus(423);
            $this->actingAs($admin)
                ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
                    'id_klien' => $transaksi->id_klien,
                ]))
                ->assertStatus(423);
        }
    }

    public function test_dp_negative_remainder_blocks_contract_submission(): void
    {
        $admin = $this->admin();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '99.99',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 1,
            'harga_beli' => '1.99',
            'harga_jual' => '1.99',
        ]);
        $transaksi->recalculateTotals();
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertSessionHasErrors('status_kontrak');

        $this->assertSame('draft', $kontrak->refresh()->status_kontrak);
    }

    public function test_minimum_safe_dp_allows_contract_submission(): void
    {
        $admin = $this->admin();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '99.99',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 1,
            'harga_beli' => '1.00',
            'harga_jual' => '1.00',
        ]);
        $transaksi->recalculateTotals();
        $kontrak = Kontrak::factory()->create(['id_transaksi' => $transaksi->id_transaksi]);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
    }

    public function test_detail_page_uses_backend_dp_calculation(): void
    {
        $admin = $this->admin();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '50.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'total_harga_jual' => '10.01',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('DP + Lunas')
            ->assertSee('Rp 5,00')
            ->assertSee('Rp 5,01');
    }

    public function test_schema_enforces_not_null_on_created_at_skema_pembayaran_and_pelunasan(): void
    {
        $columns = collect(Schema::getColumns('transaksi_pengadaan'))->keyBy('name');

        $this->assertTrue($columns->has('created_at'));
        $this->assertTrue($columns->has('skema_pembayaran'));
        $this->assertTrue($columns->has('persentase_dp'));
        $this->assertTrue($columns->has('tanggal_jatuh_tempo_dp'));
        $this->assertTrue($columns->has('tanggal_jatuh_tempo_pelunasan'));

        $this->assertFalse($columns['created_at']['nullable']);
        $this->assertFalse($columns['skema_pembayaran']['nullable']);
        $this->assertFalse($columns['tanggal_jatuh_tempo_pelunasan']['nullable']);

        $this->assertTrue($columns['persentase_dp']['nullable']);
        $this->assertTrue($columns['tanggal_jatuh_tempo_dp']['nullable']);

        $this->assertFalse(Schema::hasColumn('transaksi_pengadaan', 'updated_at'));
    }
}
