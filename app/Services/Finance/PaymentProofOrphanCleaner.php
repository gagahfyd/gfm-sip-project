<?php

namespace App\Services\Finance;

use App\Models\Pembayaran;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class PaymentProofOrphanCleaner
{
    public const MIN_GRACE_HOURS = 24;

    public const LOCK_KEY = 'keuangan:clean-orphan-payment-proofs';

    public const LOCK_TTL_SECONDS = 300;

    public function __construct(private readonly PaymentProofStorage $proofStorage)
    {
    }

    /**
     * @return array{
     *     mode: string,
     *     grace_hours: int,
     *     locked: bool,
     *     aborted: bool,
     *     abort_reason: string|null,
     *     scanned: int,
     *     referenced: int,
     *     orphans: int,
     *     eligible: int,
     *     deleted: int,
     *     failed: int,
     *     orphan_paths: array<int, string>,
     *     eligible_paths: array<int, string>,
     *     deleted_paths: array<int, string>,
     * }
     */
    public function run(bool $delete = false, int $graceHours = self::MIN_GRACE_HOURS): array
    {
        if ($graceHours < self::MIN_GRACE_HOURS) {
            throw new InvalidArgumentException('Masa tunggu minimal adalah 24 jam.');
        }

        $result = [
            'mode' => $delete ? 'delete' : 'dry-run',
            'grace_hours' => $graceHours,
            'locked' => false,
            'aborted' => false,
            'abort_reason' => null,
            'scanned' => 0,
            'referenced' => 0,
            'orphans' => 0,
            'eligible' => 0,
            'deleted' => 0,
            'failed' => 0,
            'orphan_paths' => [],
            'eligible_paths' => [],
            'deleted_paths' => [],
        ];

        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_TTL_SECONDS);

        if (! $lock->get()) {
            Log::warning('Pembersihan bukti pembayaran yatim dilewati karena proses lain masih berjalan.');

            $result['locked'] = true;
            $result['aborted'] = true;
            $result['abort_reason'] = 'Proses pembersihan lain sedang berjalan.';

            return $result;
        }

        try {
            $referencedMap = $this->loadReferencedMap($result);

            if ($referencedMap === null) {
                return $result;
            }

            $files = $this->scanProofDirectory($result);

            if ($files === null) {
                return $result;
            }

            $cutoffTimestamp = now()->subHours($graceHours)->getTimestamp();

            foreach ($files as $rawPath) {
                $path = (string) $rawPath;

                if (! $this->proofStorage->isSafePath($path)) {
                    Log::warning('Melewati path tidak aman saat memeriksa bukti pembayaran yatim.', [
                        'path' => $path,
                    ]);

                    continue;
                }

                $result['scanned']++;

                if (isset($referencedMap[$path])) {
                    $result['referenced']++;

                    continue;
                }

                $result['orphans']++;
                $result['orphan_paths'][] = $path;

                try {
                    $lastModified = Storage::disk(PaymentProofStorage::DISK)->lastModified($path);
                } catch (Throwable $exception) {
                    Log::warning('Gagal membaca waktu modifikasi berkas bukti pembayaran.', [
                        'path' => $path,
                        'error' => $exception->getMessage(),
                    ]);
                    $result['failed']++;

                    continue;
                }

                if ($lastModified > $cutoffTimestamp) {
                    continue;
                }

                $result['eligible']++;
                $result['eligible_paths'][] = $path;

                if (! $delete) {
                    continue;
                }

                // Verify again right before deletion in case a concurrent request attached this proof.
                try {
                    $stillReferenced = Pembayaran::query()
                        ->where('file_bukti_pembayaran', $path)
                        ->exists();
                } catch (Throwable $exception) {
                    Log::error('Pembersihan bukti pembayaran yatim dihentikan karena gagal memverifikasi ulang database.', [
                        'path' => $path,
                        'error' => $exception->getMessage(),
                    ]);
                    $result['aborted'] = true;
                    $result['abort_reason'] = 'Gagal memverifikasi ulang referensi database.';

                    break;
                }

                if ($stillReferenced) {
                    $result['orphans']--;
                    $result['eligible']--;
                    $result['referenced']++;
                    $result['orphan_paths'] = array_values(array_diff($result['orphan_paths'], [$path]));
                    $result['eligible_paths'] = array_values(array_diff($result['eligible_paths'], [$path]));

                    continue;
                }

                $this->deleteOrphanFile($path, $result);
            }

            Log::info('Pemeriksaan file bukti pembayaran yatim selesai.', [
                'mode' => $result['mode'],
                'grace_hours' => $graceHours,
                'scanned' => $result['scanned'],
                'referenced' => $result['referenced'],
                'orphans' => $result['orphans'],
                'eligible' => $result['eligible'],
                'deleted' => $result['deleted'],
                'failed' => $result['failed'],
                'aborted' => $result['aborted'],
            ]);

            return $result;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, int>|null
     */
    private function loadReferencedMap(array &$result): ?array
    {
        try {
            return Pembayaran::query()
                ->whereNotNull('file_bukti_pembayaran')
                ->where('file_bukti_pembayaran', '!=', '')
                ->pluck('file_bukti_pembayaran')
                ->map(static fn (mixed $value): string => (string) $value)
                ->flip()
                ->all();
        } catch (Throwable $exception) {
            Log::error('Pembersihan bukti pembayaran yatim dibatalkan karena gagal membaca referensi database.', [
                'error' => $exception->getMessage(),
            ]);

            $result['aborted'] = true;
            $result['abort_reason'] = 'Gagal membaca referensi database.';

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<int, string>|null
     */
    private function scanProofDirectory(array &$result): ?array
    {
        try {
            $disk = Storage::disk(PaymentProofStorage::DISK);

            if (! $disk->directoryExists(PaymentProofStorage::DIRECTORY)) {
                return [];
            }

            return $disk->files(PaymentProofStorage::DIRECTORY);
        } catch (Throwable $exception) {
            Log::error('Pembersihan bukti pembayaran yatim dibatalkan karena gagal membaca direktori penyimpanan.', [
                'error' => $exception->getMessage(),
            ]);

            $result['aborted'] = true;
            $result['abort_reason'] = 'Gagal membaca direktori penyimpanan bukti pembayaran.';

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function deleteOrphanFile(string $path, array &$result): void
    {
        try {
            $deleted = Storage::disk(PaymentProofStorage::DISK)->delete($path);

            if (! $deleted) {
                Log::warning('Gagal menghapus berkas bukti pembayaran yatim.', [
                    'path' => $path,
                ]);
                $result['failed']++;

                return;
            }

            $result['deleted']++;
            $result['deleted_paths'][] = $path;
        } catch (Throwable $exception) {
            Log::warning('Gagal menghapus berkas bukti pembayaran yatim.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
            $result['failed']++;
        }
    }
}
