<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\DetailPenerimaan;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Receiving\GoodsReceivingService;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use LogicException;
use PDOException;
use RuntimeException;
use Tests\TestCase;

class GoodsReceivingBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:30:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        PenerimaanBarang::flushEventListeners();
        DetailPenerimaan::flushEventListeners();
        Ketidaksesuaian::flushEventListeners();
        PenerimaanBarang::clearBootedModels();
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, po:PurchaseOrder, secondPo:PurchaseOrder}
     */
    private function seedTwoIssuedPos(): array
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
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        $detailA = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Laptop Kerja',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'RAM 16GB',
            'jumlah' => 20,
            'satuan' => 'unit',
            'harga_beli' => '100000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '110000.00',
        ]);
        $detailB = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Mouse Wireless',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Bluetooth',
            'jumlah' => 20,
            'satuan' => 'pcs',
            'harga_beli' => '50000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '55000.00',
        ]);

        foreach ([$detailA, $detailB] as $detail) {
            PenawaranVendor::create([
                'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                'id_vendor' => $vendor->id_vendor,
                'tanggal_penawaran' => '2026-12-01',
                'harga_penawaran' => $detail->harga_beli,
                'jumlah_ditawarkan' => $detail->jumlah,
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ]);
        }

        $poService = app(PurchaseOrderService::class);
        $po = $poService->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 10],
            ['id_detail_pengadaan' => $detailB->id_detail_pengadaan, 'jumlah_pesan' => 5],
        ]);
        $secondPo = $poService->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);

        return compact('admin', 'director', 'field', 'po', 'secondPo');
    }

    public function test_valid_po_receiving_succeeds_sets_po_diterima_derives_status_and_allows_non_unique_surat_jalan(): void
    {
        ['admin' => $admin, 'field' => $field, 'po' => $po, 'secondPo' => $secondPo] = $this->seedTwoIssuedPos();
        [$lineA, $lineB] = $po->details->values()->all();

        $response = $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'id_pengguna' => $admin->id_pengguna,
                'status_penerimaan' => 'terdapat_ketidaksesuaian',
                'nomor_surat_jalan' => 'SJ-2026-001',
                'tanggal_terima' => '2026-12-20',
                'catatan_pemeriksaan' => 'Seluruh barang lengkap dan baik.',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 10,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                    [
                        'id_detail_po' => $lineB->id_detail_po,
                        'jumlah_diterima' => 5,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('id_po', $po->id_po)
            ->assertJsonPath('id_pengguna', $field->id_pengguna)
            ->assertJsonPath('status_penerimaan', 'sesuai')
            ->assertJsonPath('status_po', 'diterima');

        $this->assertStringNotContainsString('harga_beli', (string) $response->getContent());
        $this->assertSame('diterima', $po->fresh()->status_po);

        // Nomor surat jalan yang sama diperbolehkan untuk PO berbeda (tidak unique global).
        $secondLine = $secondPo->details->sole();
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $secondPo), [
                'nomor_surat_jalan' => 'SJ-2026-001',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $secondLine->id_detail_po,
                        'jumlah_diterima' => 4,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('status_penerimaan', 'sesuai');

        $this->assertDatabaseCount('penerimaan_barang', 2);
        $this->assertDatabaseCount('detail_penerimaan', 3);
    }

    public function test_non_diterbitkan_po_and_duplicate_receiving_are_rejected(): void
    {
        ['field' => $field, 'po' => $po, 'secondPo' => $secondPo] = $this->seedTwoIssuedPos();
        [$lineA, $lineB] = $po->details->values()->all();

        $payload = [
            'nomor_surat_jalan' => 'SJ-DUP-001',
            'tanggal_terima' => '2026-12-20',
            'details' => [
                [
                    'id_detail_po' => $lineA->id_detail_po,
                    'jumlah_diterima' => 10,
                    'kondisi_barang' => 'Baik',
                    'hasil_pemeriksaan' => 'sesuai',
                ],
                [
                    'id_detail_po' => $lineB->id_detail_po,
                    'jumlah_diterima' => 5,
                    'kondisi_barang' => 'Baik',
                    'hasil_pemeriksaan' => 'sesuai',
                ],
            ],
        ];

        $this->actingAs($field)->postJson(route('lapangan.penerimaan.store', $po), $payload)->assertCreated();

        // Penerimaan kedua pada PO yang sudah diterima ditolak.
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('penerimaan');

        // PO yang statusnya sudah diterima tanpa record penerimaan juga ditolak.
        $secondPo->update(['status_po' => PurchaseOrder::STATUS_DITERIMA]);
        $secondLine = $secondPo->details->sole();

        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $secondPo), [
                'nomor_surat_jalan' => 'SJ-ERR-002',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $secondLine->id_detail_po,
                        'jumlah_diterima' => 4,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('penerimaan');

        $this->assertDatabaseCount('penerimaan_barang', 1);
    }

    public function test_incomplete_duplicate_or_foreign_po_details_are_rejected(): void
    {
        ['field' => $field, 'po' => $po, 'secondPo' => $secondPo] = $this->seedTwoIssuedPos();
        [$lineA] = $po->details->values()->all();
        $foreignLine = $secondPo->details->sole();

        // Parsial (hanya 1 dari 2 detail PO)
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-PARTIAL',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 10,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details');

        // Duplikat id_detail_po
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-DUP-LINE',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 5,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 5,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.id_detail_po');

        // Detail milik PO lain
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-FOREIGN',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 10,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                    [
                        'id_detail_po' => $foreignLine->id_detail_po,
                        'jumlah_diterima' => 4,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.1.id_detail_po');

        $this->assertDatabaseCount('penerimaan_barang', 0);
        $this->assertSame('diterbitkan', $po->fresh()->status_po);
    }

    public function test_negative_or_excess_received_qty_and_invalid_discrepancy_rules_are_rejected(): void
    {
        ['field' => $field, 'secondPo' => $po] = $this->seedTwoIssuedPos();
        $line = $po->details->sole(); // jumlah_pesan = 4

        // Negatif
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-NEG',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => -1,
                    'kondisi_barang' => 'Kurang',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.jumlah_diterima');

        // Melebihi jumlah pesanan
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-OVER',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 5,
                    'kondisi_barang' => 'Lebih',
                    'hasil_pemeriksaan' => 'sesuai',
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.jumlah_diterima');

        // Kurang jumlah tanpa ketidaksesuaian jenis kurang_jumlah (meski ada jenis rusak)
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-SHORT',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 2,
                    'kondisi_barang' => 'Kurang dan rusak',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [[
                        'jenis_ketidaksesuaian' => 'rusak',
                        'jumlah_bermasalah' => 1,
                        'deskripsi' => 'Layar retak',
                    ]],
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.ketidaksesuaian');

        // Hasil tidak_sesuai tanpa catatan ketidaksesuaian
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-NOMSG',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 4,
                    'kondisi_barang' => 'Cacat',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [],
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.ketidaksesuaian');

        // jumlah_bermasalah melebihi jumlah_pesan
        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-OVER-DISC',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 4,
                    'kondisi_barang' => 'Rusak',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [[
                        'jenis_ketidaksesuaian' => 'rusak',
                        'jumlah_bermasalah' => 5,
                        'deskripsi' => 'Melebihi jumlah pesan',
                    ]],
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details.0.ketidaksesuaian.0.jumlah_bermasalah');

        $this->assertDatabaseCount('penerimaan_barang', 0);
    }

    public function test_multiple_discrepancies_on_one_detail_and_zero_received_qty_are_stored_with_derived_status(): void
    {
        ['field' => $field, 'po' => $po] = $this->seedTwoIssuedPos();
        [$lineA, $lineB] = $po->details->values()->all();

        $response = $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'status_penerimaan' => 'sesuai', // Harus diabaikan oleh backend
                'nomor_surat_jalan' => 'SJ-DISC-001',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 7,
                        'kondisi_barang' => '3 kurang, 1 rusak',
                        'hasil_pemeriksaan' => 'tidak_sesuai',
                        'ketidaksesuaian' => [
                            [
                                'jenis_ketidaksesuaian' => 'kurang_jumlah',
                                'jumlah_bermasalah' => 3,
                                'deskripsi' => 'Kurang 3 unit saat pengiriman.',
                            ],
                            [
                                'jenis_ketidaksesuaian' => 'rusak',
                                'jumlah_bermasalah' => 1,
                                'deskripsi' => 'Satu unit casing pecah.',
                            ],
                        ],
                    ],
                    [
                        'id_detail_po' => $lineB->id_detail_po,
                        'jumlah_diterima' => 0,
                        'kondisi_barang' => 'Tidak terkirim',
                        'hasil_pemeriksaan' => 'tidak_sesuai',
                        'ketidaksesuaian' => [
                            [
                                'jenis_ketidaksesuaian' => 'kurang_jumlah',
                                'jumlah_bermasalah' => 5,
                                'deskripsi' => 'Seluruh mouse belum ikut terkirim.',
                            ],
                        ],
                    ],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('status_penerimaan', 'terdapat_ketidaksesuaian')
            ->assertJsonPath('status_po', 'diterima')
            ->assertJsonCount(2, 'details.0.ketidaksesuaian')
            ->assertJsonCount(1, 'details.1.ketidaksesuaian');

        $this->assertDatabaseCount('ketidaksesuaian', 3);
        $this->assertSame('terdapat_ketidaksesuaian', PenerimaanBarang::query()->sole()->status_penerimaan);
        $this->assertSame('diterima', $po->fresh()->status_po);
        $this->assertSame(
            ['belum_ditindaklanjuti', 'belum_ditindaklanjuti', 'belum_ditindaklanjuti'],
            Ketidaksesuaian::query()->pluck('status')->all()
        );
    }

    public function test_mid_transaction_failure_rolls_back_all_records_and_keeps_po_diterbitkan(): void
    {
        ['field' => $field, 'secondPo' => $po] = $this->seedTwoIssuedPos();
        $line = $po->details->sole();

        Ketidaksesuaian::creating(function (): void {
            throw new RuntimeException('forced discrepancy failure');
        });

        try {
            app(GoodsReceivingService::class)->record($po, $field, [
                'nomor_surat_jalan' => 'SJ-FAIL',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 2,
                    'kondisi_barang' => 'Kurang',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [[
                        'jenis_ketidaksesuaian' => 'kurang_jumlah',
                        'jumlah_bermasalah' => 2,
                        'deskripsi' => 'Kurang 2 unit',
                    ]],
                ]],
            ]);
            $this->fail('Transaksi seharusnya rollback penuh saat ketidaksesuaian gagal disimpan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('forced discrepancy failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('penerimaan_barang', 0);
        $this->assertDatabaseCount('detail_penerimaan', 0);
        $this->assertDatabaseCount('ketidaksesuaian', 0);
        $this->assertSame('diterbitkan', $po->fresh()->status_po);
    }

    public function test_deadlock_retries_once_and_lock_timeout_exhaustion_returns_safe_conflict(): void
    {
        ['field' => $field, 'po' => $po, 'secondPo' => $secondPo] = $this->seedTwoIssuedPos();
        [$lineA, $lineB] = $po->details->values()->all();

        $calls = 0;
        PenerimaanBarang::creating(function () use (&$calls): void {
            $calls++;
            if ($calls === 1) {
                throw new DeadlockException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found');
            }
        });

        $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-DEADLOCK',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $lineA->id_detail_po,
                        'jumlah_diterima' => 10,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                    [
                        'id_detail_po' => $lineB->id_detail_po,
                        'jumlah_diterima' => 5,
                        'kondisi_barang' => 'Baik',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertCreated();

        $this->assertSame(2, $calls);

        PenerimaanBarang::flushEventListeners();
        PenerimaanBarang::clearBootedModels();

        $timeoutCalls = 0;
        PenerimaanBarang::creating(function () use (&$timeoutCalls): void {
            $timeoutCalls++;
            $pdo = new PDOException('SQLSTATE[HY000]: General error: 1205 Lock wait timeout exceeded', 1205);
            $pdo->errorInfo = ['HY000', 1205, 'Lock wait timeout exceeded'];
            throw new QueryException('mysql', 'insert into `penerimaan_barang`', [], $pdo);
        });

        $secondLine = $secondPo->details->sole();
        $response = $this->actingAs($field)
            ->postJson(route('lapangan.penerimaan.store', $secondPo), [
                'nomor_surat_jalan' => 'SJ-TIMEOUT',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $secondLine->id_detail_po,
                    'jumlah_diterima' => 4,
                    'kondisi_barang' => 'Baik',
                    'hasil_pemeriksaan' => 'sesuai',
                ]],
            ]);

        $response->assertStatus(409);
        $this->assertSame(3, $timeoutCalls);
        $this->assertStringNotContainsString('SQLSTATE', (string) $response->json('message'));
        $this->assertSame('diterbitkan', $secondPo->fresh()->status_po);
    }

    public function test_only_penerima_lapangan_can_record_receiving(): void
    {
        ['admin' => $admin, 'director' => $director, 'secondPo' => $po] = $this->seedTwoIssuedPos();
        $line = $po->details->sole();

        $payload = [
            'nomor_surat_jalan' => 'SJ-UNAUTH',
            'tanggal_terima' => '2026-12-20',
            'details' => [[
                'id_detail_po' => $line->id_detail_po,
                'jumlah_diterima' => 4,
                'kondisi_barang' => 'Baik',
                'hasil_pemeriksaan' => 'sesuai',
            ]],
        ];

        $this->post(route('lapangan.penerimaan.store', $po), $payload)->assertRedirect(route('login'));
        $this->actingAs($admin)->postJson(route('lapangan.penerimaan.store', $po), $payload)->assertForbidden();
        $this->actingAs($director)->postJson(route('lapangan.penerimaan.store', $po), $payload)->assertForbidden();
        $this->actingAs($admin)->postJson(route('lapangan.penerimaan.store', 999999), $payload)->assertForbidden();
        $this->actingAs($director)->postJson(route('lapangan.penerimaan.store', 999999), $payload)->assertForbidden();

        $this->assertDatabaseCount('penerimaan_barang', 0);
        $this->assertSame('diterbitkan', $po->fresh()->status_po);
    }

    public function test_recorded_receiving_details_and_discrepancies_are_immutable_and_have_no_edit_or_delete_routes(): void
    {
        foreach ([
            'lapangan.penerimaan.edit',
            'lapangan.penerimaan.update',
            'lapangan.penerimaan.destroy',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), 'Route tidak seharusnya ada: '.$routeName);
        }

        ['field' => $field, 'secondPo' => $po] = $this->seedTwoIssuedPos();
        $line = $po->details->sole();

        $penerimaan = app(GoodsReceivingService::class)->record($po, $field, [
            'nomor_surat_jalan' => 'SJ-IMMUT',
            'tanggal_terima' => '2026-12-20',
            'details' => [[
                'id_detail_po' => $line->id_detail_po,
                'jumlah_diterima' => 2,
                'kondisi_barang' => 'Kurang',
                'hasil_pemeriksaan' => 'tidak_sesuai',
                'ketidaksesuaian' => [[
                    'jenis_ketidaksesuaian' => 'kurang_jumlah',
                    'jumlah_bermasalah' => 2,
                    'deskripsi' => 'Kurang 2 unit',
                ]],
            ]],
        ]);

        $detail = $penerimaan->details->sole();
        $disc = $detail->ketidaksesuaian->sole();

        try {
            $penerimaan->update(['nomor_surat_jalan' => 'SJ-CHANGED']);
            $this->fail('Penerimaan barang tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame('SJ-IMMUT', $penerimaan->fresh()->nomor_surat_jalan);
        }

        try {
            $penerimaan->delete();
            $this->fail('Penerimaan barang tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('penerimaan_barang', ['id_penerimaan' => $penerimaan->id_penerimaan]);
        }

        try {
            $detail->update(['jumlah_diterima' => 4]);
            $this->fail('Detail penerimaan tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame(2, $detail->fresh()->jumlah_diterima);
        }

        try {
            $detail->delete();
            $this->fail('Detail penerimaan tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('detail_penerimaan', ['id_detail_penerimaan' => $detail->id_detail_penerimaan]);
        }

        try {
            $disc->update(['deskripsi' => 'Diubah']);
            $this->fail('Atribut inti ketidaksesuaian tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame('Kurang 2 unit', $disc->fresh()->deskripsi);
        }

        try {
            $disc->delete();
            $this->fail('Ketidaksesuaian tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('ketidaksesuaian', ['id_ketidaksesuaian' => $disc->id_ketidaksesuaian]);
        }

        // Perubahan status ketidaksesuaian untuk alur tindak lanjut (Group 8B) tetap diizinkan.
        $disc->refresh()->update(['status' => Ketidaksesuaian::STATUS_DALAM_PROSES]);
        $this->assertSame('dalam_proses', $disc->fresh()->status);
    }
}
