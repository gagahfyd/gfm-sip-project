<?php

namespace App\Http\Controllers\Administrasi;

use App\Exceptions\TransactionNumberLockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StoreTransaksiPengadaanRequest;
use App\Http\Requests\Administrasi\UpdateTransaksiPengadaanRequest;
use App\Models\Klien;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Services\Procurement\TransactionNumberGenerator;
use App\Support\PaymentSchedule;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiPengadaanController extends Controller
{
    private const NUMBER_GENERATION_ATTEMPTS = 5;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $transaksi = TransaksiPengadaan::query()
            ->with(['klien', 'kontrak'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nomor_transaksi', 'like', "%{$search}%")
                        ->orWhere('nama_proyek', 'like', "%{$search}%")
                        ->orWhereHas('klien', function ($query) use ($search) {
                            $query->where('nama_perusahaan', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.transaksi-pengadaan.index', [
            'transaksi' => $transaksi,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('administrasi.transaksi-pengadaan.create', [
            'transaksi' => new TransaksiPengadaan([
                'status_transaksi' => 'draft',
                'skema_pembayaran' => 'lunas',
                'persentase_dp' => PaymentSchedule::DEFAULT_PERCENTAGE,
            ]),
            'klienList' => Klien::query()->orderBy('nama_perusahaan')->get(),
        ]);
    }

    public function store(
        StoreTransaksiPengadaanRequest $request,
        TransactionNumberGenerator $numberGenerator,
    ): RedirectResponse {
        $data = $request->validated();
        $data['id_pengguna'] = $request->user()->id_pengguna;
        $data['status_transaksi'] = TransaksiPengadaan::STATUS_DRAFT;

        if ($data['skema_pembayaran'] === 'lunas') {
            $data['persentase_dp'] = null;
            $data['tanggal_jatuh_tempo_dp'] = null;
        }

        $createdAt = CarbonImmutable::now('Asia/Jakarta');

        try {
            $transaksi = $this->createWithGeneratedNumber($data, $createdAt, $numberGenerator);
        } catch (TransactionNumberLockException $exception) {
            abort(423, $exception->getMessage());
        }

        return redirect()
            ->route('administrasi.transaksi-pengadaan.show', $transaksi)
            ->with('success', 'Transaksi pengadaan berhasil ditambahkan.');
    }

    public function show(TransaksiPengadaan $transaksiPengadaan): View
    {
        $transaksiPengadaan
            ->load([
                'klien',
                'pengguna',
                'kontrak',
                'details' => function ($query) use ($transaksiPengadaan): void {
                    $query->orderBy('id_detail_pengadaan');

                    if ($transaksiPengadaan->jenis_pengadaan === 'barang') {
                        $query
                            ->withCount('penawaranVendor')
                            ->with([
                                'penawaranVendor' => fn ($offerQuery) => $offerQuery
                                    ->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)
                                    ->with('vendor:id_vendor,nama_vendor'),
                            ]);
                    }
                },
            ])
            ->loadCount('details');

        $paymentSchedule = null;
        $paymentScheduleError = null;

        try {
            $paymentSchedule = PaymentSchedule::forTransaction($transaksiPengadaan);
        } catch (DomainException $exception) {
            $paymentScheduleError = $exception->getMessage();
        }

        return view('administrasi.transaksi-pengadaan.show', [
            'transaksi' => $transaksiPengadaan,
            'paymentSchedule' => $paymentSchedule,
            'paymentScheduleError' => $paymentScheduleError,
        ]);
    }

    public function edit(TransaksiPengadaan $transaksiPengadaan): View
    {
        $transaksiPengadaan->loadMissing('kontrak');
        $this->ensureEditable($transaksiPengadaan);

        return view('administrasi.transaksi-pengadaan.edit', [
            'transaksi' => $transaksiPengadaan,
            'klienList' => Klien::query()->orderBy('nama_perusahaan')->get(),
        ]);
    }

    public function update(UpdateTransaksiPengadaanRequest $request, TransaksiPengadaan $transaksiPengadaan): RedirectResponse
    {
        $data = $request->validated();
        unset($data['status_transaksi']);

        if ($data['skema_pembayaran'] === 'lunas') {
            $data['persentase_dp'] = null;
            $data['tanggal_jatuh_tempo_dp'] = null;
        }

        $transaksi = DB::transaction(function () use ($transaksiPengadaan, $data) {
            // Match contract and detail writes: lock the transaction row before its contract.
            $locked = TransaksiPengadaan::query()
                ->whereKey($transaksiPengadaan->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $kontrak = $locked->kontrak()->lockForUpdate()->first();

            if (in_array($locked->status_transaksi, [TransaksiPengadaan::STATUS_SELESAI, TransaksiPengadaan::STATUS_DIBATALKAN], true)) {
                abort(423, 'Transaksi pengadaan yang sudah selesai atau dibatalkan tidak dapat diubah.');
            }

            if ($kontrak?->isLocked()) {
                abort(423, $kontrak->lockMessage());
            }

            if ($data['jenis_pengadaan'] !== $locked->jenis_pengadaan && $locked->details()->exists()) {
                throw ValidationException::withMessages([
                    'jenis_pengadaan' => 'Jenis pengadaan tidak dapat diubah karena transaksi sudah memiliki detail.',
                ]);
            }

            $locked->update($data);

            return $locked;
        });

        return redirect()
            ->route('administrasi.transaksi-pengadaan.show', $transaksi)
            ->with('success', 'Transaksi pengadaan berhasil diperbarui.');
    }

    public function destroy(TransaksiPengadaan $transaksiPengadaan): RedirectResponse
    {
        abort(
            423,
            'Transaksi pengadaan bernomor merupakan catatan operasional yang tidak dapat dihapus.'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createWithGeneratedNumber(
        array $data,
        CarbonImmutable $createdAt,
        TransactionNumberGenerator $numberGenerator,
    ): TransaksiPengadaan {
        $year = (int) $createdAt->format('Y');

        // The advisory lock spans allocation and insert; DB::transaction alone does not serialize readers.
        return $numberGenerator->withYearLock($year, function () use ($data, $createdAt, $numberGenerator, $year) {
            for ($attempt = 1; $attempt <= self::NUMBER_GENERATION_ATTEMPTS; $attempt++) {
                try {
                    return DB::transaction(function () use ($data, $createdAt, $numberGenerator, $year) {
                        $transaksi = new TransaksiPengadaan($data);
                        $transaksi->nomor_transaksi = $numberGenerator->next($year);
                        $transaksi->created_at = $createdAt;
                        $transaksi->save();

                        return $transaksi;
                    });
                } catch (UniqueConstraintViolationException $exception) {
                    if (! $this->isTransactionNumberCollision($exception)) {
                        throw $exception;
                    }

                    if ($attempt === self::NUMBER_GENERATION_ATTEMPTS) {
                        abort(423, 'Nomor transaksi tidak dapat dibuat karena terjadi benturan berulang. Silakan coba lagi.');
                    }
                } catch (DeadlockException|QueryException $exception) {
                    if (! $exception instanceof DeadlockException && ! $this->isConcurrencyFailure($exception)) {
                        throw $exception;
                    }

                    if ($attempt === self::NUMBER_GENERATION_ATTEMPTS) {
                        abort(423, 'Nomor transaksi tidak dapat dibuat karena terjadi konflik database. Silakan coba lagi.');
                    }

                    usleep(25_000 * $attempt);
                }
            }

            abort(423, 'Nomor transaksi tidak dapat dibuat. Silakan coba lagi.');
        });
    }

    private function isTransactionNumberCollision(UniqueConstraintViolationException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'transaksi_pengadaan_nomor_transaksi_unique')
            || str_contains($message, 'transaksi_pengadaan.nomor_transaksi');
    }

    private function isConcurrencyFailure(QueryException $exception): bool
    {
        $code = $exception->getCode();
        $message = strtolower($exception->getMessage());

        return in_array($code, [40001, '40001'], true)
            || str_contains($message, 'deadlock')
            || str_contains($message, 'lock wait timeout');
    }

    private function ensureEditable(TransaksiPengadaan $transaksi): void
    {
        if (in_array($transaksi->status_transaksi, [TransaksiPengadaan::STATUS_SELESAI, TransaksiPengadaan::STATUS_DIBATALKAN], true)) {
            abort(423, 'Transaksi pengadaan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        if ($transaksi->kontrak?->isLocked()) {
            abort(423, $transaksi->kontrak->lockMessage());
        }
    }
}
