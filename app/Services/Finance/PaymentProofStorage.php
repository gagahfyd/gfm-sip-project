<?php

namespace App\Services\Finance;

use App\Exceptions\Finance\PaymentProofStorageException;
use App\Models\Pembayaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentProofStorage
{
    public const DISK = 'local';

    public const DIRECTORY = 'bukti-pembayaran';

    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public function store(UploadedFile $file): string
    {
        $extension = strtolower((string) $file->extension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new PaymentProofStorageException('Format berkas bukti pembayaran tidak didukung.');
        }

        $filename = Str::uuid()->toString().'.'.$extension;

        try {
            $storedPath = $file->storeAs(self::DIRECTORY, $filename, self::DISK);
        } catch (Throwable $exception) {
            throw new PaymentProofStorageException(
                'Bukti pembayaran gagal disimpan. Silakan coba lagi.',
                0,
                $exception
            );
        }

        if (! $this->isSafePath($storedPath) || ! Storage::disk(self::DISK)->exists($storedPath)) {
            throw new PaymentProofStorageException('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        return $storedPath;
    }

    public function isSafePath(?string $path): bool
    {
        return is_string($path)
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && ! str_contains($path, "\0")
            && preg_match('#^bukti-pembayaran/[A-Za-z0-9][A-Za-z0-9._-]*$#', $path) === 1;
    }

    public function download(Pembayaran $pembayaran): StreamedResponse
    {
        $path = $pembayaran->file_bukti_pembayaran;

        if (! $this->isSafePath($path) || ! Storage::disk(self::DISK)->exists($path)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $downloadName = 'bukti-pembayaran-'.$pembayaran->id_pembayaran.($extension !== '' ? '.'.$extension : '');

        return Storage::disk(self::DISK)->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function deleteQuietly(?string $path, array $context = []): bool
    {
        if (! $this->isSafePath($path)) {
            return false;
        }

        try {
            if (! Storage::disk(self::DISK)->exists($path)) {
                return true;
            }

            $deleted = Storage::disk(self::DISK)->delete($path);

            if (! $deleted) {
                Log::warning('Gagal menghapus berkas bukti pembayaran.', array_merge($context, [
                    'path' => $path,
                ]));

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Gagal menghapus berkas bukti pembayaran.', array_merge($context, [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]));

            return false;
        }
    }
}
