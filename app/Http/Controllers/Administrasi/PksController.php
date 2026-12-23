<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workforce\StoreBulkPksRequest;
use App\Http\Requests\Workforce\StorePksRequest;
use App\Http\Requests\Workforce\SubmitPksApprovalRequest;
use App\Http\Requests\Workforce\UpdatePksRequest;
use App\Http\Requests\Workforce\UploadSignedPksRequest;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Services\Documents\PdfDocumentService;
use App\Services\Workforce\PksReadService;
use App\Services\Workforce\PksService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PksController extends Controller
{
    public function create(Request $request): View
    {
        Gate::forUser($request->user())->authorize('create', Pks::class);

        $transactions = TransaksiPengadaan::query()
            ->with([
                'klien:id_klien,nama_perusahaan',
                'details:id_detail_pengadaan,id_transaksi,jumlah',
                'pks:id_pks,id_transaksi,id_tenaga_kerja',
            ])
            ->withCount('pks')
            ->where('jenis_pengadaan', 'jasa')
            ->whereHas('kontrak', fn ($query) => $query->where('status_kontrak', 'valid'))
            ->orderByDesc('id_transaksi')
            ->get()
            ->filter(fn (TransaksiPengadaan $tx): bool => (int) $tx->details->sum('jumlah') > $tx->pks_count)
            ->values();

        $workers = TenagaKerja::query()
            ->where('status', '!=', TenagaKerja::STATUS_TIDAK_AKTIF)
            ->orderBy('keahlian')
            ->orderBy('nama')
            ->get(['id_tenaga_kerja', 'nama', 'keahlian', 'status']);

        $selectedTransactionId = (int) $request->query('transaksi', old('id_transaksi', $transactions->first()?->id_transaksi ?? 0));

        $transactionMeta = $transactions->mapWithKeys(function (TransaksiPengadaan $tx): array {
            $totalKuota = (int) $tx->details->sum('jumlah');
            $sisaKuota = max(0, $totalKuota - (int) $tx->pks_count);

            return [
                $tx->id_transaksi => [
                    'sisa_kuota' => $sisaKuota,
                    'total_kuota' => $totalKuota,
                    'assigned_worker_ids' => $tx->pks->pluck('id_tenaga_kerja')->map(fn ($id) => (int) $id)->values()->all(),
                ],
            ];
        })->all();

        return view('administrasi.pks.create', [
            'transactions' => $transactions,
            'workers' => $workers,
            'selectedTransactionId' => $selectedTransactionId,
            'transactionMeta' => $transactionMeta,
        ]);
    }

    public function store(
        StorePksRequest $request,
        TransaksiPengadaan $transaksiPengadaan,
        PksService $service,
        PksReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('create', Pks::class);

        $pks = $service->create($transaksiPengadaan, $request->validated());

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($pks, $request->user()), 201);
        }

        return redirect()
            ->route('pks.show', $pks)
            ->with('success', 'Draft PKS '.$pks->nomor_pks.' berhasil dibuat.');
    }

    public function storeBulk(
        StoreBulkPksRequest $request,
        TransaksiPengadaan $transaksiPengadaan,
        PksService $service,
        PdfDocumentService $pdfs
    ): RedirectResponse {
        Gate::forUser($request->user())->authorize('create', Pks::class);

        $validated = $request->validated();
        $created = $service->createBulkDrafts(
            $transaksiPengadaan,
            $validated['worker_ids'],
            $validated['categories'],
            $pdfs,
            $validated['tanggal_pembuatan'] ?? null,
            true,
        );

        if ($created->count() === 1) {
            $single = $created->first();

            return redirect()
                ->route('pks.show', $single)
                ->with('success', "PKS {$single->nomor_pks} berhasil dibuat dan diajukan kepada Direktur.");
        }

        return redirect()
            ->route('pks.index')
            ->with('success', "{$created->count()} PKS individual berhasil dibuat dan diajukan kepada Direktur.");
    }

    public function edit(Request $request, Pks $pks, PksReadService $reader): View|RedirectResponse
    {
        Gate::forUser($request->user())->authorize('update', $pks);

        $loaded = $reader->loadFor($pks, $request->user());

        if ($loaded->status_pks !== Pks::STATUS_DRAFT || $loaded->penempatanSdm !== null) {
            return redirect()
                ->route('pks.show', $loaded)
                ->with('error', 'Hanya PKS berstatus Draft tanpa penempatan SDM yang dapat diubah.');
        }

        $workers = TenagaKerja::query()
            ->where(function ($query) use ($loaded): void {
                $query->where('status', '!=', TenagaKerja::STATUS_TIDAK_AKTIF)
                    ->orWhere('id_tenaga_kerja', $loaded->id_tenaga_kerja);
            })
            ->orderBy('nama')
            ->get(['id_tenaga_kerja', 'nama', 'keahlian', 'status']);

        return view('administrasi.pks.edit', [
            'pks' => $loaded,
            'workers' => $workers,
        ]);
    }

    public function update(
        UpdatePksRequest $request,
        Pks $pks,
        PksService $service,
        PksReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('update', $pks);

        $updated = $service->updateDraft($pks, $request->validated());

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($updated, $request->user()));
        }

        return redirect()
            ->route('pks.show', $updated)
            ->with('success', 'Draft PKS berhasil diperbarui.');
    }

    public function destroy(Request $request, Pks $pks, PksService $service): JsonResponse|RedirectResponse
    {
        Gate::forUser($request->user())->authorize('delete', $pks);

        $service->deleteDraft($pks);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('pks.index')
            ->with('success', 'Draft PKS berhasil dihapus.');
    }

    public function markWaitingSignature(
        Request $request,
        Pks $pks,
        PksService $service,
        PksReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('markWaitingSignature', $pks);

        $updated = $service->markWaitingSignature($pks);

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($updated, $request->user()));
        }

        return redirect()
            ->route('pks.show', $updated)
            ->with('success', 'Status PKS berhasil diperbarui menjadi Menunggu Tanda Tangan.');
    }

    public function uploadSignedDocument(
        UploadSignedPksRequest $request,
        Pks $pks,
        PksService $service,
        PksReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('uploadSignedDocument', $pks);

        $validated = $request->validated();
        $signed = $service->uploadSignedDocument(
            $pks,
            $request->file('file_pks'),
            $validated['tanggal_penandatanganan'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($signed, $request->user()));
        }

        return redirect()
            ->route('pks.show', $signed)
            ->with('success', 'Dokumen PKS bertanda tangan berhasil diunggah dan status PKS menjadi Ditandatangani.');
    }

    public function submitForApproval(
        SubmitPksApprovalRequest $request,
        Pks $pks,
        PksService $service,
        PdfDocumentService $pdfs
    ): RedirectResponse {
        Gate::forUser($request->user())->authorize('submitForApproval', $pks);

        $wasRejected = $pks->status_pks === Pks::STATUS_DITOLAK;
        $submitted = $service->submitForApproval($pks, $request->validated(), $pdfs);

        return redirect()
            ->route('pks.show', $submitted)
            ->with(
                'success',
                $wasRejected
                    ? 'PKS berhasil diajukan ulang kepada Direktur.'
                    : 'PKS berhasil diajukan kepada Direktur untuk persetujuan.'
            );
    }
}
