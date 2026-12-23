<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\UploadKontrakRequest;
use App\Models\DetailPengadaan;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Services\Documents\PdfDocumentService;
use App\Services\Finance\InvoiceIssuanceService;
use App\Services\Procurement\TransactionLifecycleService;
use App\Support\PaymentSchedule;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class KontrakController extends Controller
{
    private const STATUSES = ['draft', 'diajukan', 'ditolak', 'disetujui', 'valid', 'dibatalkan'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $kontrak = Kontrak::query()
            ->with(['transaksi.klien', 'pengguna'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nomor_kontrak', 'like', "%{$search}%")
                        ->orWhereHas('transaksi', function ($query) use ($search) {
                            $query->where('nomor_transaksi', 'like', "%{$search}%")
                                ->orWhere('nama_proyek', 'like', "%{$search}%")
                                ->orWhereHas('klien', function ($query) use ($search) {
                                    $query->where('nama_perusahaan', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status_kontrak', $status))
            ->orderByDesc('id_kontrak')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.kontrak.index', [
            'kontrak' => $kontrak,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(TransaksiPengadaan $transaksiPengadaan): View|RedirectResponse
    {
        $kontrak = $transaksiPengadaan->kontrak()->first();

        if ($kontrak) {
            return redirect()
                ->route('administrasi.kontrak.show', $kontrak)
                ->with('error', 'Transaksi pengadaan ini sudah memiliki kontrak.');
        }

        $transaksiPengadaan->load([
            'klien',
            'details' => fn ($query) => $query->orderBy('id_detail_pengadaan'),
            'details.penawaranVendor' => fn ($query) => $query->where('status_pemilihan', 'dipilih'),
        ]);

        return view('administrasi.kontrak.create', [
            'transaksi' => $transaksiPengadaan,
        ]);
    }

    public function store(TransaksiPengadaan $transaksiPengadaan): RedirectResponse
    {
        $kontrak = null;
        $created = false;

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                [$kontrak, $created] = DB::transaction(function () use ($transaksiPengadaan) {
                    $transaksi = $this->lockTransaksi($transaksiPengadaan->id_transaksi);
                    $existing = $transaksi->kontrak()->lockForUpdate()->first();

                    if ($existing) {
                        return [$existing, false];
                    }

                    $prefix = $this->numberPrefix($transaksi, now()->year);

                    return [
                        $transaksi->kontrak()->create([
                            'id_pengguna' => null,
                            'nomor_kontrak' => $prefix.$this->nextSequence($prefix),
                            'tanggal_pengajuan' => null,
                            'tanggal_persetujuan' => null,
                            'tanggal_validasi' => null,
                            'status_kontrak' => 'draft',
                            'file_kontrak' => null,
                            'catatan_penolakan' => null,
                        ]),
                        true,
                    ];
                });

                break;
            } catch (UniqueConstraintViolationException $exception) {
                $existing = $transaksiPengadaan->kontrak()->first();

                if ($existing) {
                    $kontrak = $existing;
                    $created = false;
                    break;
                }

                if ($attempt === 5) {
                    report($exception);
                    break;
                }
            }
        }

        if (! $kontrak instanceof Kontrak) {
            abort(423, 'Nomor kontrak gagal dibuat. Silakan coba lagi.');
        }

        if ($created) {
            app(TransactionLifecycleService::class)->syncById((int) $kontrak->id_transaksi);
        }

        return redirect()
            ->route('administrasi.kontrak.show', $kontrak)
            ->with(
                $created ? 'success' : 'error',
                $created
                    ? 'Draft kontrak berhasil dibuat.'
                    : 'Transaksi pengadaan ini sudah memiliki kontrak.'
            );
    }

    public function show(Kontrak $kontrak): View
    {
        $this->loadKontrak($kontrak);
        [$paymentSchedule, $paymentScheduleError] = $this->resolvePaymentSchedule($kontrak->transaksi);

        return view('administrasi.kontrak.show', [
            'kontrak' => $kontrak,
            'paymentSchedule' => $paymentSchedule,
            'paymentScheduleError' => $paymentScheduleError,
            'paymentScheduleResolved' => true,
        ]);
    }

    public function ajukan(Kontrak $kontrak): RedirectResponse
    {
        $wasRejected = DB::transaction(function () use ($kontrak): bool {
            $transaksi = $this->lockTransaksi($kontrak->id_transaksi);
            $kontrak = $this->lockKontrak($transaksi, $kontrak->id_kontrak);

            if (! in_array($kontrak->status_kontrak, ['draft', 'ditolak'], true)) {
                abort(423, 'Kontrak hanya dapat diajukan dari status Draft atau Ditolak.');
            }

            $isResubmission = $kontrak->status_kontrak === 'ditolak';

            $details = $transaksi->details()
                ->withCount([
                    'penawaranVendor as selected_offers_count' => fn ($query) => $query
                        ->where('status_pemilihan', 'dipilih'),
                ])
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'status_kontrak' => 'Kontrak belum memiliki detail kebutuhan yang dapat dihitung.',
                ]);
            }

            if ($transaksi->jenis_pengadaan === 'barang') {
                $invalid = $details->first(
                    fn (DetailPengadaan $detail) => (int) $detail->selected_offers_count !== 1
                );

                if ($invalid) {
                    throw ValidationException::withMessages([
                        'status_kontrak' => 'Setiap detail kebutuhan barang harus memiliki tepat satu penawaran vendor yang dipilih sebelum kontrak diajukan.',
                    ]);
                }
            }

            $transaksi->recalculateTotals();

            try {
                PaymentSchedule::assertReadyForContract($transaksi);
            } catch (DomainException $exception) {
                throw ValidationException::withMessages([
                    'status_kontrak' => $exception->getMessage(),
                ]);
            }

            $kontrak->update([
                'tanggal_pengajuan' => now()->toDateString(),
                'status_kontrak' => 'diajukan',
            ]);

            return $isResubmission;
        });

        app(TransactionLifecycleService::class)->syncById((int) $kontrak->id_transaksi);

        return redirect()
            ->route('administrasi.kontrak.show', $kontrak)
            ->with(
                'success',
                $wasRejected
                    ? 'Kontrak berhasil diajukan ulang kepada Direktur.'
                    : 'Kontrak berhasil diajukan kepada Direktur.'
            );
    }

    public function unggah(UploadKontrakRequest $request, Kontrak $kontrak): RedirectResponse
    {
        $newPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use ($request, $kontrak, &$newPath, &$oldPath) {
                $transaksi = $this->lockTransaksi($kontrak->id_transaksi);
                $kontrak = $this->lockKontrak($transaksi, $kontrak->id_kontrak);

                if ($kontrak->status_kontrak !== 'disetujui') {
                    abort(423, 'Dokumen hanya dapat diunggah setelah kontrak disetujui Direktur.');
                }

                $newPath = $request->file('file_kontrak')->store('kontrak', 'local');

                if (! is_string($newPath) || $newPath === '') {
                    throw new RuntimeException('Dokumen kontrak gagal disimpan.');
                }

                $oldPath = $kontrak->file_kontrak;

                $kontrak->update([
                    'file_kontrak' => $newPath,
                    'tanggal_validasi' => now()->toDateString(),
                    'status_kontrak' => 'valid',
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($newPath) && $newPath !== '') {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        $refreshedKontrak = $kontrak->fresh();
        if ($refreshedKontrak instanceof Kontrak) {
            app(InvoiceIssuanceService::class)->ensureIssuedForValidContract($refreshedKontrak);
        }

        app(TransactionLifecycleService::class)->syncById((int) $kontrak->id_transaksi);

        return redirect()
            ->route('administrasi.kontrak.show', $kontrak)
            ->with('success', 'Dokumen kontrak bertanda tangan berhasil diunggah. Kontrak telah Valid.');
    }

    public function dokumen(Kontrak $kontrak): StreamedResponse
    {
        if (! is_string($kontrak->file_kontrak) || ! Storage::disk('local')->exists($kontrak->file_kontrak)) {
            abort(404, 'Dokumen kontrak tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $kontrak->file_kontrak,
            basename($kontrak->file_kontrak)
        );
    }

    public function pdf(Kontrak $kontrak, PdfDocumentService $pdfs): Response
    {
        $binary = $pdfs->renderContract($kontrak);
        $filename = $pdfs->safeFilename('Kontrak', $kontrak->nomor_kontrak ?: 'draft-'.$kontrak->id_kontrak);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{0: array{basisPoints:int,dpCents:int,sisaCents:int}|null, 1: string|null}
     */
    private function resolvePaymentSchedule(TransaksiPengadaan $transaksi): array
    {
        try {
            return [PaymentSchedule::forTransaction($transaksi), null];
        } catch (DomainException $exception) {
            return [null, $exception->getMessage()];
        }
    }

    private function loadKontrak(Kontrak $kontrak): void
    {
        $kontrak->load([
            'transaksi.klien',
            'transaksi.details' => fn ($query) => $query->orderBy('id_detail_pengadaan'),
            'transaksi.details.penawaranVendor' => fn ($query) => $query
                ->where('status_pemilihan', 'dipilih')
                ->with('vendor'),
            'pengguna',
            'invoice',
        ]);
    }

    private function nextSequence(string $prefix): string
    {
        $numbers = Kontrak::query()
            ->where('nomor_kontrak', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('nomor_kontrak');

        $highest = 0;

        foreach ($numbers as $number) {
            $suffix = substr((string) $number, strlen($prefix));

            if (ctype_digit($suffix)) {
                $highest = max($highest, (int) $suffix);
            }
        }

        return str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    private function numberPrefix(TransaksiPengadaan $transaksi, int $year): string
    {
        $code = match ($transaksi->jenis_pengadaan) {
            'barang' => '1',
            'jasa' => '2',
        };

        return "GFM/KTR/{$code}/{$year}/";
    }

    private function lockTransaksi(int $id): TransaksiPengadaan
    {
        return TransaksiPengadaan::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockKontrak(TransaksiPengadaan $transaksi, int $id): Kontrak
    {
        return Kontrak::query()
            ->whereKey($id)
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->lockForUpdate()
            ->firstOrFail();
    }
}