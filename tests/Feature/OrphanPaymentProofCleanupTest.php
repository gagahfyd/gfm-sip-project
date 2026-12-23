<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Services\Finance\PaymentProofOrphanCleaner;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class OrphanPaymentProofCleanupTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Cache::lock(PaymentProofOrphanCleaner::LOCK_KEY)->forceRelease();
    }

    public function test_dry_run_detects_orphan_files_without_deleting_anything(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $activePath = 'bukti-pembayaran/aktif.pdf';
        $oldOrphan = 'bukti-pembayaran/yatim-lama.pdf';
        $freshOrphan = 'bukti-pembayaran/yatim-baru.pdf';

        $this->putProofWithAge($activePath, '%PDF-1.4 active', 48);
        $this->putProofWithAge($oldOrphan, '%PDF-1.4 orphan-old', 30);
        $this->putProofWithAge($freshOrphan, '%PDF-1.4 orphan-fresh', 2);

        $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => $activePath,
        ]);

        Log::spy();

        $this->artisan('keuangan:clean-orphan-payment-proofs')
            ->expectsOutputToContain('Mode: DRY-RUN')
            ->expectsOutputToContain('File diperiksa: 3')
            ->expectsOutputToContain('File masih direferensikan: 1')
            ->expectsOutputToContain('File yatim: 2')
            ->expectsOutputToContain('File memenuhi masa tunggu: 1')
            ->expectsOutputToContain('File dihapus: 0')
            ->expectsOutputToContain('File gagal dihapus: 0')
            ->assertExitCode(0);

        Storage::disk('local')->assertExists($activePath);
        Storage::disk('local')->assertExists($oldOrphan);
        Storage::disk('local')->assertExists($freshOrphan);

        Log::shouldHaveReceived('info')->once();
    }

    public function test_delete_mode_removes_only_orphans_older_than_grace_period_and_preserves_new_active_and_legacy_files(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $activePath = 'bukti-pembayaran/aktif-lama.pdf';
        $legacyPath = 'bukti-pembayaran/legacy-2025-lama.jpg';
        $orphan23h = 'bukti-pembayaran/yatim-23h.pdf';
        $orphan2h = 'bukti-pembayaran/yatim-2h.png';
        $orphan25h = 'bukti-pembayaran/yatim-25h.pdf';
        $outsideFile = 'kontrak/kontrak-lama.pdf';
        $rootFile = 'catatan-penting.txt';

        $this->putProofWithAge($activePath, '%PDF-1.4 active', 48);
        $this->putProofWithAge($legacyPath, 'legacy-image-bytes', 100);
        $this->putProofWithAge($orphan23h, '%PDF-1.4 orphan-23h', 23);
        $this->putProofWithAge($orphan2h, 'orphan-2h', 2);
        $this->putProofWithAge($orphan25h, '%PDF-1.4 orphan-25h', 25);
        $this->putProofWithAge($outsideFile, '%PDF-1.4 kontrak', 72);
        $this->putProofWithAge($rootFile, 'catatan', 72);

        $this->paymentFor($invoice, '300000.00', [
            'file_bukti_pembayaran' => $activePath,
        ]);
        $this->paymentFor($invoice, '700000.00', [
            'file_bukti_pembayaran' => $legacyPath,
        ]);

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
            ->expectsOutputToContain('Mode: DELETE')
            ->expectsOutputToContain('File diperiksa: 5')
            ->expectsOutputToContain('File masih direferensikan: 2')
            ->expectsOutputToContain('File yatim: 3')
            ->expectsOutputToContain('File memenuhi masa tunggu: 1')
            ->expectsOutputToContain('File dihapus: 1')
            ->expectsOutputToContain('File gagal dihapus: 0')
            ->assertExitCode(0);

        Storage::disk('local')->assertMissing($orphan25h);
        Storage::disk('local')->assertExists($activePath);
        Storage::disk('local')->assertExists($legacyPath);
        Storage::disk('local')->assertExists($orphan23h);
        Storage::disk('local')->assertExists($orphan2h);
        Storage::disk('local')->assertExists($outsideFile);
        Storage::disk('local')->assertExists($rootFile);
        $this->assertTrue(Storage::disk('local')->directoryExists('bukti-pembayaran'));
    }

    public function test_unsafe_and_traversal_paths_are_rejected_and_never_deleted(): void
    {
        Storage::disk('local')->put('bukti-pembayaran/normal-aman.pdf', '%PDF-1.4 safe');
        $deletedTargets = [];
        $base = Storage::disk('local');

        $wrapped = new class($base->getDriver(), $base->getAdapter(), $base->getConfig(), $deletedTargets) extends FilesystemAdapter
        {
            public function __construct($driver, $adapter, array $config, public array &$deletedTargets)
            {
                parent::__construct($driver, $adapter, $config);
            }

            public function files($directory = null, $recursive = false): array
            {
                return [
                    '../.env',
                    'bukti-pembayaran/../rahasia.pdf',
                    'bukti-pembayaran\\windows.pdf',
                    'bukti-pembayaran/sub/nested.pdf',
                    'kontrak/dokumen-kontrak.pdf',
                ];
            }

            public function delete($paths): bool
            {
                foreach ((array) $paths as $p) {
                    $this->deletedTargets[] = $p;
                }

                return true;
            }
        };

        Storage::set('local', $wrapped);
        Log::spy();

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
            ->expectsOutputToContain('File diperiksa: 0')
            ->expectsOutputToContain('File dihapus: 0')
            ->assertExitCode(0);

        $this->assertSame([], $deletedTargets);
        Log::shouldHaveReceived('warning')->times(5);
    }

    public function test_database_query_failure_aborts_without_deleting_any_files(): void
    {
        $orphanOld = 'bukti-pembayaran/yatim-db-error.pdf';
        $this->putProofWithAge($orphanOld, '%PDF-1.4 orphan', 48);

        Schema::drop('kuitansi');
        Schema::drop('pembayaran');

        Log::spy();

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
            ->expectsOutputToContain('Gagal membaca referensi database.')
            ->assertExitCode(1);

        Storage::disk('local')->assertExists($orphanOld);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_storage_delete_failure_is_logged_and_does_not_corrupt_other_files(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $activePath = 'bukti-pembayaran/aktif.pdf';
        $failFalsePath = 'bukti-pembayaran/gagal-false.pdf';
        $failThrowPath = 'bukti-pembayaran/gagal-throw.pdf';
        $deletablePath = 'bukti-pembayaran/terhapus.pdf';

        $this->putProofWithAge($activePath, '%PDF-1.4 active', 48);
        $this->putProofWithAge($failFalsePath, '%PDF-1.4 fail-false', 48);
        $this->putProofWithAge($failThrowPath, '%PDF-1.4 fail-throw', 48);
        $this->putProofWithAge($deletablePath, '%PDF-1.4 deletable', 48);

        $this->paymentFor($invoice, '500000.00', [
            'file_bukti_pembayaran' => $activePath,
        ]);

        $base = Storage::disk('local');
        $wrapped = new class($base->getDriver(), $base->getAdapter(), $base->getConfig(), $failFalsePath, $failThrowPath) extends FilesystemAdapter
        {
            public function __construct(
                $driver,
                $adapter,
                array $config,
                private readonly string $failFalsePath,
                private readonly string $failThrowPath
            ) {
                parent::__construct($driver, $adapter, $config);
            }

            public function delete($paths): bool
            {
                if ($paths === $this->failFalsePath) {
                    return false;
                }

                if ($paths === $this->failThrowPath) {
                    throw new RuntimeException('Simulasi gagal menghapus berkas yatim.');
                }

                return parent::delete($paths);
            }
        };

        Storage::set('local', $wrapped);
        Log::spy();

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
            ->expectsOutputToContain('File diperiksa: 4')
            ->expectsOutputToContain('File masih direferensikan: 1')
            ->expectsOutputToContain('File yatim: 3')
            ->expectsOutputToContain('File memenuhi masa tunggu: 3')
            ->expectsOutputToContain('File dihapus: 1')
            ->expectsOutputToContain('File gagal dihapus: 2')
            ->assertExitCode(0);

        Storage::disk('local')->assertMissing($deletablePath);
        Storage::disk('local')->assertExists($activePath);
        Storage::disk('local')->assertExists($failFalsePath);
        Storage::disk('local')->assertExists($failThrowPath);

        Log::shouldHaveReceived('warning')->twice();
    }

    public function test_file_that_becomes_referenced_before_deletion_is_not_deleted(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $racePath = 'bukti-pembayaran/baru-direferensikan.pdf';
        $this->putProofWithAge($racePath, '%PDF-1.4 race-file', 48);

        $base = Storage::disk('local');
        $attachCallback = function () use ($invoice, $racePath): void {
            $this->paymentFor($invoice, '500000.00', [
                'file_bukti_pembayaran' => $racePath,
            ]);
        };

        $wrapped = new class($base->getDriver(), $base->getAdapter(), $base->getConfig(), $racePath, $attachCallback) extends FilesystemAdapter
        {
            private bool $triggered = false;

            public function __construct(
                $driver,
                $adapter,
                array $config,
                private readonly string $racePath,
                private readonly \Closure $attachCallback
            ) {
                parent::__construct($driver, $adapter, $config);
            }

            public function lastModified($path): int
            {
                if ($path === $this->racePath && ! $this->triggered) {
                    $this->triggered = true;
                    ($this->attachCallback)();
                }

                return parent::lastModified($path);
            }
        };

        Storage::set('local', $wrapped);

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
            ->expectsOutputToContain('File diperiksa: 1')
            ->expectsOutputToContain('File masih direferensikan: 1')
            ->expectsOutputToContain('File yatim: 0')
            ->expectsOutputToContain('File dihapus: 0')
            ->assertExitCode(0);

        Storage::disk('local')->assertExists($racePath);
    }

    public function test_grace_hours_below_minimum_and_concurrent_lock_are_rejected_safely(): void
    {
        $orphanOld = 'bukti-pembayaran/yatim-aman.pdf';
        $this->putProofWithAge($orphanOld, '%PDF-1.4 orphan', 48);

        $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true, '--hours' => 12])
            ->expectsOutputToContain('Opsi --hours minimal 24 jam.')
            ->assertExitCode(1);

        Storage::disk('local')->assertExists($orphanOld);

        $heldLock = Cache::lock(PaymentProofOrphanCleaner::LOCK_KEY, 60);
        $this->assertTrue($heldLock->get());

        try {
            $this->artisan('keuangan:clean-orphan-payment-proofs', ['--delete' => true])
                ->expectsOutputToContain('Proses pembersihan lain sedang berjalan.')
                ->assertExitCode(1);
        } finally {
            $heldLock->release();
        }

        Storage::disk('local')->assertExists($orphanOld);
    }

    private function putProofWithAge(string $path, string $content, int $ageHours): void
    {
        Storage::disk('local')->put($path, $content);
        $fullPath = Storage::disk('local')->path($path);
        touch($fullPath, now()->subHours($ageHours)->getTimestamp());
    }
}
