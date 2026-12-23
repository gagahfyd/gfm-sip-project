<?php

namespace App\Http\Controllers\Workforce;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Pks;
use App\Services\Documents\PdfDocumentService;
use App\Services\Workforce\PksReadService;
use App\Services\Workforce\PksService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PksReadController extends Controller
{
    public function index(Request $request, PksReadService $reader): JsonResponse|View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, Pks::STATUS_OPTIONS, true)) {
            $status = '';
        }

        $paginator = $reader->paginateFor($user, 10, $search, $status);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => collect($paginator->items())
                    ->map(fn (Pks $item): array => $reader->presentSummary($item, $user))
                    ->values()
                    ->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ]);
        }

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.pks.index'
            : 'administrasi.pks.index';

        return view($view, [
            'pksList' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Pks $pks, PksReadService $reader): JsonResponse|View
    {
        $user = $request->user();

        if ($request->expectsJson()) {
            return response()->json(
                $reader->presentDetail($pks, $user)
            );
        }

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.pks.show'
            : 'administrasi.pks.show';

        return view($view, [
            'pks' => $reader->loadFor($pks, $user),
        ]);
    }

    public function dokumen(Request $request, Pks $pks): StreamedResponse
    {
        Gate::forUser($request->user())->authorize('downloadDocument', $pks);

        $path = $pks->file_pks;

        if (! is_string($path) || $path === '' || ! Storage::disk(PksService::PRIVATE_DISK)->exists($path)) {
            abort(404, 'Dokumen PKS tidak ditemukan.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $pks->nomor_pks) ?: 'pks-'.$pks->id_pks;
        $downloadName = $extension !== '' ? "{$safeNumber}.{$extension}" : $safeNumber;

        return Storage::disk(PksService::PRIVATE_DISK)->download($path, $downloadName);
    }

    public function draftPdf(Request $request, Pks $pks, PdfDocumentService $pdfs): Response
    {
        Gate::forUser($request->user())->authorize('downloadDocument', $pks);

        $disk = Storage::disk(PksService::PRIVATE_DISK);
        $path = $pks->draftPdfPath();

        if (! $disk->exists($path)) {
            abort(404, 'Dokumen draf PKS belum tersedia.');
        }

        $filename = $pdfs->safeFilename('PKS-Pengajuan', $pks->nomor_pks);

        return response((string) $disk->get($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approvedPdf(Request $request, Pks $pks, PdfDocumentService $pdfs): Response
    {
        Gate::forUser($request->user())->authorize('downloadDocument', $pks);

        if (! in_array($pks->status_pks, [Pks::STATUS_DISETUJUI, Pks::STATUS_MENUNGGU_TANDA_TANGAN, Pks::STATUS_DITANDATANGANI], true)) {
            abort(404, 'Dokumen PKS yang disetujui belum tersedia.');
        }

        $disk = Storage::disk(PksService::PRIVATE_DISK);
        $path = $pks->approvedPdfPath();

        if (! $disk->exists($path)) {
            abort(404, 'Dokumen PKS yang disetujui belum tersedia.');
        }

        $filename = $pdfs->safeFilename('PKS-Disetujui', $pks->nomor_pks);

        return response((string) $disk->get($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
