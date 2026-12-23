<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PDOException;
use RuntimeException;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_new_payment_without_proof_is_rejected_without_persisting_anything(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'jumlah_pembayaran' => '250000.00',
            'file_bukti_pembayaran' => null,
        ])->assertRedirect(route('keuangan.pembayaran.create', $invoice))
            ->assertSessionHasErrors('file_bukti_pembayaran');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('kuitansi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_valid_pdf_jpg_jpeg_png_and_exact_5mb_files_are_accepted_and_stored_privately(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        $files = [
            'pdf' => ['ext' => 'pdf', 'file' => $this->fakePaymentProof('../../client-hack-name.pdf')],
            'jpg' => ['ext' => 'jpg', 'file' => UploadedFile::fake()->image('bukti.jpg')],
            'jpeg' => ['ext' => 'jpg', 'file' => UploadedFile::fake()->image('bukti.jpeg')],
            'png' => ['ext' => 'png', 'file' => UploadedFile::fake()->image('bukti.png')],
            'max' => [
                'ext' => 'pdf',
                'file' => UploadedFile::fake()->createWithContent(
                    'batas-5mb.pdf',
                    "%PDF-1.4\n".str_repeat('0', (5120 * 1024) - 9)
                ),
            ],
        ];

        foreach ($files as $label => $item) {
            $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
            $token = $this->paymentToken($admin, $invoice);

            $this->submitPayment($admin, $invoice, $token, [
                'jumlah_pembayaran' => '100000.00',
                'file_bukti_pembayaran' => $item['file'],
            ])->assertSessionHas('success');

            $payment = Pembayaran::query()->where('id_invoice', $invoice->id_invoice)->sole();

            $this->assertNotNull($payment->file_bukti_pembayaran, "Gagal pada tipe {$label}");
            $this->assertStringStartsWith('bukti-pembayaran/', $payment->file_bukti_pembayaran);
            $this->assertStringNotContainsString('client-hack-name', $payment->file_bukti_pembayaran);
            $this->assertStringEndsWith('.'.$item['ext'], $payment->file_bukti_pembayaran);

            Storage::disk('local')->assertExists($payment->file_bukti_pembayaran);
            Storage::disk('public')->assertMissing($payment->file_bukti_pembayaran);
            $this->assertFalse(file_exists(public_path('storage/'.$payment->file_bukti_pembayaran)));

            $publicResponse = $this->get('/storage/'.$payment->file_bukti_pembayaran);
            $this->assertTrue(in_array($publicResponse->status(), [403, 404], true));
        }
    }

    public function test_oversized_and_invalid_mime_or_spoofed_files_are_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $spoofedPdfPath = tempnam(sys_get_temp_dir(), 'spoof_pdf_');
        $spoofedJpgPath = tempnam(sys_get_temp_dir(), 'spoof_jpg_');
        file_put_contents($spoofedPdfPath, 'plain text bukan pdf');
        file_put_contents($spoofedJpgPath, '<?php echo "hack"; ?>');

        try {
            $invalidFiles = [
                'oversized' => UploadedFile::fake()->createWithContent(
                    'terlalu-besar.pdf',
                    "%PDF-1.4\n".str_repeat('0', (5120 * 1024) + 1)
                ),
                'txt' => UploadedFile::fake()->createWithContent('catatan.txt', 'bukan bukti pembayaran'),
                'spoofed_pdf' => new UploadedFile($spoofedPdfPath, 'palsu.pdf', 'application/pdf', null, true),
                'spoofed_jpg' => new UploadedFile($spoofedJpgPath, 'palsu.jpg', 'image/jpeg', null, true),
            ];

            foreach ($invalidFiles as $case => $file) {
                $token = $this->paymentToken($admin, $invoice);

                $this->submitPayment($admin, $invoice, $token, [
                    'jumlah_pembayaran' => '100000.00',
                    'file_bukti_pembayaran' => $file,
                ])->assertRedirect(route('keuangan.pembayaran.create', $invoice))
                    ->assertSessionHasErrors('file_bukti_pembayaran');

                $this->assertDatabaseCount('pembayaran', 0);
                $this->assertSame([], Storage::disk('local')->allFiles(), "Case {$case} seharusnya tidak menyimpan file.");
            }
        } finally {
            @unlink($spoofedPdfPath);
            @unlink($spoofedJpgPath);
        }
    }

    public function test_dp_and_settlement_payments_store_separate_proofs_and_reupload_only_updates_target_record(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $field = $this->userWithRole(UserRole::PENERIMA_LAPANGAN);

        $kontrak = $this->validKontrak('1000000.00', [], $admin, [
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
        ]);
        $invoice = $this->invoiceFor($kontrak);

        $dpBytes = "%PDF-1.4\nbukti-dp-lama-unik-001";
        $settlementBytes = "%PDF-1.4\nbukti-pelunasan-unik-002";

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '300000.00',
            'keterangan' => 'Pembayaran DP',
            'file_bukti_pembayaran' => UploadedFile::fake()->createWithContent('dp.pdf', $dpBytes),
        ])->assertSessionHas('success');

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '700000.00',
            'keterangan' => 'Pelunasan',
            'file_bukti_pembayaran' => UploadedFile::fake()->createWithContent('pelunasan.pdf', $settlementBytes),
        ])->assertSessionHas('success');

        [$dpPayment, $settlementPayment] = Pembayaran::query()->orderBy('id_pembayaran')->get()->all();
        $oldDpPath = $dpPayment->file_bukti_pembayaran;
        $settlementPath = $settlementPayment->file_bukti_pembayaran;

        $this->assertNotSame($oldDpPath, $settlementPath);
        Storage::disk('local')->assertExists($oldDpPath);
        Storage::disk('local')->assertExists($settlementPath);

        $dpDownload = $this->actingAs($admin)
            ->get(route('keuangan.pembayaran.bukti', $dpPayment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$dpPayment->id_pembayaran.'.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertCacheControlPrivateNoStore($dpDownload->headers->get('Cache-Control'));
        $this->assertSame($dpBytes, $dpDownload->streamedContent());

        $settlementDownload = $this->actingAs($director)
            ->get(route('keuangan.pembayaran.bukti', $settlementPayment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$settlementPayment->id_pembayaran.'.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertCacheControlPrivateNoStore($settlementDownload->headers->get('Cache-Control'));
        $this->assertSame($settlementBytes, $settlementDownload->streamedContent());
        $this->assertNotSame($dpDownload->streamedContent(), $settlementDownload->streamedContent());

        $this->actingAs($field)
            ->get(route('keuangan.pembayaran.bukti', $dpPayment))
            ->assertForbidden();

        // Re-upload DP proof only (even though invoice is now lunas)
        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $dpPayment), [
            'proof_pembayaran_id' => $dpPayment->id_pembayaran,
            'file_bukti_pembayaran' => UploadedFile::fake()->image('dp-baru.png'),
        ])->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('success');

        $dpPayment->refresh();
        $settlementPayment->refresh();
        $invoice->refresh();

        $this->assertNotSame($oldDpPath, $dpPayment->file_bukti_pembayaran);
        $this->assertStringEndsWith('.png', $dpPayment->file_bukti_pembayaran);
        Storage::disk('local')->assertExists($dpPayment->file_bukti_pembayaran);
        Storage::disk('local')->assertMissing($oldDpPath);

        $this->assertSame($settlementPath, $settlementPayment->file_bukti_pembayaran);
        Storage::disk('local')->assertExists($settlementPath);
        $this->assertSame('1000000.00', $invoice->total_terbayar);
        $this->assertSame('lunas', $invoice->status_invoice);
    }

    public function test_reupload_rejects_missing_oversized_invalid_mime_and_spoofed_files_without_touching_old_proof(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        $originalBytes = "%PDF-1.4\nbukti-asli-tidak-berubah";
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', $originalBytes);
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        $spoofedPdfPath = tempnam(sys_get_temp_dir(), 'reupload_spoof_pdf_');
        $spoofedJpgPath = tempnam(sys_get_temp_dir(), 'reupload_spoof_jpg_');
        file_put_contents($spoofedPdfPath, 'plain text bukan pdf');
        file_put_contents($spoofedJpgPath, '<?php echo "hack"; ?>');

        try {
            $invalidPayloads = [
                'missing' => [],
                'oversized' => [
                    'file_bukti_pembayaran' => UploadedFile::fake()->createWithContent(
                        'terlalu-besar.pdf',
                        "%PDF-1.4\n".str_repeat('0', (5120 * 1024) + 1)
                    ),
                ],
                'txt' => [
                    'file_bukti_pembayaran' => UploadedFile::fake()->createWithContent('catatan.txt', 'bukan bukti pembayaran'),
                ],
                'spoofed_pdf' => [
                    'file_bukti_pembayaran' => new UploadedFile($spoofedPdfPath, 'palsu.pdf', 'application/pdf', null, true),
                ],
                'spoofed_jpg' => [
                    'file_bukti_pembayaran' => new UploadedFile($spoofedJpgPath, 'palsu.jpg', 'image/jpeg', null, true),
                ],
            ];

            foreach ($invalidPayloads as $case => $filePayload) {
                $this->actingAs($admin)
                    ->from(route('keuangan.invoice.show', $invoice))
                    ->post(route('keuangan.pembayaran.bukti.store', $payment), array_merge([
                        'proof_pembayaran_id' => $payment->id_pembayaran,
                    ], $filePayload))
                    ->assertRedirect(route('keuangan.invoice.show', $invoice))
                    ->assertSessionHasErrors('file_bukti_pembayaran');

                $this->assertSame('bukti-pembayaran/lama.pdf', $payment->fresh()->file_bukti_pembayaran);
                Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');
                $this->assertSame($originalBytes, Storage::disk('local')->get('bukti-pembayaran/lama.pdf'));
                $this->assertSame(
                    ['bukti-pembayaran/lama.pdf'],
                    Storage::disk('local')->allFiles(),
                    "Case {$case} seharusnya tidak meninggalkan file baru."
                );
            }
        } finally {
            @unlink($spoofedPdfPath);
            @unlink($spoofedJpgPath);
        }
    }

    public function test_new_payment_handles_storage_failure_without_creating_records_or_orphan_files(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['throw', 'false'] as $mode) {
            Storage::fake('local');
            $this->replaceLocalDiskWithFailingPut($mode);

            $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
            $token = $this->paymentToken($admin, $invoice);

            $this->submitPayment($admin, $invoice, $token, [
                'jumlah_pembayaran' => '250000.00',
            ])->assertRedirect(route('keuangan.invoice.show', $invoice))
                ->assertSessionHas('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');

            $invoice->refresh();

            $this->assertDatabaseCount('pembayaran', 0);
            $this->assertDatabaseCount('kuitansi', 0);
            $this->assertSame('0.00', $invoice->total_terbayar);
            $this->assertSame('belum_dibayar', $invoice->status_invoice);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_reupload_preserves_old_file_when_new_file_storage_fails(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', '%PDF-1.4 lama');
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        $this->replaceLocalDiskWithFailingPut('throw');

        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'proof_pembayaran_id' => $payment->id_pembayaran,
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');

        $this->assertSame('bukti-pembayaran/lama.pdf', $payment->fresh()->file_bukti_pembayaran);
        Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');
        $this->assertSame(['bukti-pembayaran/lama.pdf'], Storage::disk('local')->allFiles());
    }

    public function test_reupload_rolls_back_and_cleans_new_file_when_database_update_fails(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', '%PDF-1.4 lama');
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        Pembayaran::updating(function (): void {
            throw new RuntimeException('Simulasi kegagalan database.');
        });

        try {
            $response = $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
                'proof_pembayaran_id' => $payment->id_pembayaran,
                'file_bukti_pembayaran' => $this->fakePaymentProof(),
            ]);

            $response->assertStatus(500);
        } finally {
            Pembayaran::flushEventListeners();
        }

        $this->assertSame('bukti-pembayaran/lama.pdf', $payment->fresh()->file_bukti_pembayaran);
        Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');
        $this->assertSame(['bukti-pembayaran/lama.pdf'], Storage::disk('local')->allFiles());
    }

    public function test_reupload_converts_lock_wait_timeout_into_safe_redirect_and_cleans_new_file(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', '%PDF-1.4 lama');
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        Pembayaran::updating(function (): void {
            $pdoException = new PDOException('SQLSTATE[HY000]: General error: 1205 Lock wait timeout exceeded');
            throw new QueryException('mysql', 'update pembayaran', [], $pdoException);
        });

        try {
            $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
                'proof_pembayaran_id' => $payment->id_pembayaran,
                'file_bukti_pembayaran' => $this->fakePaymentProof(),
            ])->assertRedirect(route('keuangan.invoice.show', $invoice))
                ->assertSessionHas('error', 'Bukti pembayaran sedang diproses oleh permintaan lain. Silakan coba lagi.');
        } finally {
            Pembayaran::flushEventListeners();
        }

        $this->assertSame('bukti-pembayaran/lama.pdf', $payment->fresh()->file_bukti_pembayaran);
        Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');
        $this->assertSame(['bukti-pembayaran/lama.pdf'], Storage::disk('local')->allFiles());
    }

    public function test_post_commit_old_file_cleanup_failure_when_delete_returns_false_keeps_committed_update_and_logs_warning(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', '%PDF-1.4 lama');
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        $this->replaceLocalDiskWithFailingDelete('false');
        Log::spy();

        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'proof_pembayaran_id' => $payment->id_pembayaran,
            'file_bukti_pembayaran' => UploadedFile::fake()->image('bukti-pengganti.jpg'),
        ])->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('success');

        $newPath = $payment->fresh()->file_bukti_pembayaran;
        $this->assertNotSame('bukti-pembayaran/lama.pdf', $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Gagal menghapus berkas bukti pembayaran.'
                && ($context['reason'] ?? null) === 'replaced_payment_proof'
                && ($context['id_pembayaran'] ?? null) === $payment->id_pembayaran
                && ($context['path'] ?? null) === 'bukti-pembayaran/lama.pdf');
    }

    public function test_post_commit_old_file_cleanup_failure_when_delete_throws_keeps_committed_update_and_logs_warning(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/lama.pdf', '%PDF-1.4 lama');
        $payment = $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/lama.pdf',
        ]);

        $this->replaceLocalDiskWithFailingDelete('throw');
        Log::spy();

        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'proof_pembayaran_id' => $payment->id_pembayaran,
            'file_bukti_pembayaran' => UploadedFile::fake()->image('bukti-pengganti-2.png'),
        ])->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('success');

        $newPath = $payment->fresh()->file_bukti_pembayaran;
        $this->assertNotSame('bukti-pembayaran/lama.pdf', $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertExists('bukti-pembayaran/lama.pdf');

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Gagal menghapus berkas bukti pembayaran.'
                && ($context['reason'] ?? null) === 'replaced_payment_proof'
                && ($context['id_pembayaran'] ?? null) === $payment->id_pembayaran
                && ($context['path'] ?? null) === 'bukti-pembayaran/lama.pdf'
                && str_contains((string) ($context['error'] ?? ''), 'Simulasi gagal menghapus berkas.'));
    }

    public function test_nonexistent_payment_id_returns_not_found_for_authorized_roles_and_forbidden_for_field_staff(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $field = $this->userWithRole(UserRole::PENERIMA_LAPANGAN);

        $this->get(route('keuangan.pembayaran.bukti', 999999))->assertRedirect(route('login'));
        $this->post(route('keuangan.pembayaran.bukti.store', 999999), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertRedirect(route('login'));

        $this->actingAs($admin)->get(route('keuangan.pembayaran.bukti', 999999))->assertNotFound();
        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', 999999), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertNotFound();

        $this->actingAs($director)->get(route('keuangan.pembayaran.bukti', 999999))->assertNotFound();
        $this->actingAs($director)->post(route('keuangan.pembayaran.bukti.store', 999999), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertForbidden();

        $this->actingAs($field)->get(route('keuangan.pembayaran.bukti', 999999))->assertForbidden();
        $this->actingAs($field)->post(route('keuangan.pembayaran.bukti.store', 999999), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertForbidden();
    }

    public function test_historical_payment_without_proof_renders_gracefully_and_can_be_completed_when_lunas(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin), [
            'total_terbayar' => '1000000.00',
            'status_invoice' => 'lunas',
        ]);
        $payment = $this->paymentFor($invoice, '1000000.00', [
            'file_bukti_pembayaran' => null,
        ]);
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->actingAs($admin)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('Bukti belum tersedia')
            ->assertSee('Unggah Bukti')
            ->assertDontSee('Catat Pembayaran');

        $this->actingAs($director)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('Bukti belum tersedia')
            ->assertDontSee('Unggah Bukti');

        $this->actingAs($admin)
            ->get(route('keuangan.kuitansi.show', $receipt))
            ->assertOk()
            ->assertSee('Bukti belum tersedia');

        $this->actingAs($admin)
            ->get(route('keuangan.pembayaran.bukti', $payment))
            ->assertNotFound();

        // Admin attaches missing proof on a settled (lunas) invoice
        $this->actingAs($admin)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'proof_pembayaran_id' => $payment->id_pembayaran,
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('success');

        $payment->refresh();
        $invoice->refresh();
        $receipt->refresh();

        $this->assertNotNull($payment->file_bukti_pembayaran);
        Storage::disk('local')->assertExists($payment->file_bukti_pembayaran);
        $this->assertSame('1000000.00', $payment->jumlah_pembayaran);
        $this->assertSame('1000000.00', $invoice->total_terbayar);
        $this->assertSame('lunas', $invoice->status_invoice);
        $this->assertSame('GFM/KWT/2026/001', $receipt->nomor_kuitansi);
    }

    public function test_download_rejects_traversal_or_out_of_scope_paths_with_not_found(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('kontrak/dokumen-lain.pdf', '%PDF-1.4 kontrak');

        foreach (['../.env', 'kontrak/dokumen-lain.pdf', 'bukti-pembayaran/tidak-ada.pdf'] as $badPath) {
            $payment = $this->paymentFor($invoice, '100000.00', [
                'file_bukti_pembayaran' => $badPath,
            ]);

            $this->actingAs($admin)
                ->get(route('keuangan.pembayaran.bukti', $payment))
                ->assertNotFound();
        }
    }

    public function test_kuitansi_show_displays_pdf_download_link_and_payment_proof_link(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));
        Storage::disk('local')->put('bukti-pembayaran/bukti.pdf', '%PDF-1.4');
        $payment = $this->paymentFor($invoice, '1000000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/bukti.pdf',
        ]);
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        foreach ([$admin, $director] as $user) {
            $response = $this->actingAs($user)
                ->get(route('keuangan.kuitansi.show', $receipt))
                ->assertOk()
                ->assertSee('Unduh Kuitansi')
                ->assertSee(route('keuangan.kuitansi.pdf', $receipt), false)
                ->assertSee('Unduh Bukti Pembayaran')
                ->assertSee(route('keuangan.pembayaran.bukti', $payment), false)
                ->assertDontSee('href="#"', false);

            $html = $response->getContent();
            $this->assertMatchesRegularExpression('/<a\b[^>]*href="[^"]*\/keuangan\/kuitansi\/'.$receipt->id_kuitansi.'\/pdf"[^>]*>\s*Unduh Kuitansi\s*<\/a>/s', $html);
        }

        $this->assertTrue(Route::has('keuangan.kuitansi.pdf'));
        $this->assertSame($payment->id_pembayaran, $receipt->fresh()->id_pembayaran);
        $this->assertSame($receipt->id_kuitansi, Kuitansi::query()->sole()->id_kuitansi);
    }

    private function assertCacheControlPrivateNoStore(?string $header): void
    {
        $value = strtolower((string) $header);

        $this->assertStringContainsString('private', $value);
        $this->assertStringContainsString('no-store', $value);
    }

    private function replaceLocalDiskWithFailingDelete(string $mode): void
    {
        $base = Storage::disk('local');

        $wrapped = new class($base->getDriver(), $base->getAdapter(), $base->getConfig(), $mode) extends FilesystemAdapter
        {
            public function __construct($driver, $adapter, array $config, private readonly string $mode)
            {
                parent::__construct($driver, $adapter, $config);
            }

            public function delete($paths): bool
            {
                if ($this->mode === 'throw') {
                    throw new RuntimeException('Simulasi gagal menghapus berkas.');
                }

                return false;
            }
        };

        Storage::set('local', $wrapped);
    }

    private function replaceLocalDiskWithFailingPut(string $mode): void
    {
        $base = Storage::disk('local');

        $wrapped = new class($base->getDriver(), $base->getAdapter(), $base->getConfig(), $mode) extends FilesystemAdapter
        {
            public function __construct($driver, $adapter, array $config, private readonly string $mode)
            {
                parent::__construct($driver, $adapter, $config);
            }

            public function putFileAs($path, $file, $name = null, $options = []): string|false
            {
                if ($this->mode === 'throw') {
                    throw new RuntimeException('Simulasi kegagalan disk saat menulis berkas.');
                }

                return false;
            }
        };

        Storage::set('local', $wrapped);
    }
}
