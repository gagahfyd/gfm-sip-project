<?php

namespace App\Http\Controllers\Receiving;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Services\Receiving\GoodsReceivingReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenerimaanBarangReadController extends Controller
{
    public function index(Request $request, GoodsReceivingReadService $reader): JsonResponse|View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, [PenerimaanBarang::STATUS_SESUAI, PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN], true)) {
            $status = '';
        }

        $paginator = $reader->paginateFor($user, 10, $search, $status);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => collect($paginator->items())
                    ->map(fn (PenerimaanBarang $item): array => $reader->presentSummary($item, $user))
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

        if ($user->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            return view('lapangan.penerimaan.index', [
                'penerimaanList' => $paginator,
                'pendingPos' => $reader->pendingPurchaseOrdersForField($user),
                'search' => $search,
                'status' => $status,
            ]);
        }

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.penerimaan.index'
            : 'administrasi.penerimaan.index';

        return view($view, [
            'penerimaanList' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(
        Request $request,
        PenerimaanBarang $penerimaanBarang,
        GoodsReceivingReadService $reader
    ): JsonResponse|View {
        $user = $request->user();

        if ($request->expectsJson()) {
            return response()->json(
                $reader->presentDetail($penerimaanBarang, $user)
            );
        }

        $projected = $reader->loadFor($penerimaanBarang, $user);

        if ($user->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            return view('lapangan.penerimaan.show', [
                'penerimaan' => $projected,
            ]);
        }

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.penerimaan.show'
            : 'administrasi.penerimaan.show';

        return view($view, [
            'penerimaan' => $projected,
        ]);
    }

    public function indexDiscrepancies(Request $request, GoodsReceivingReadService $reader): JsonResponse|View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, Ketidaksesuaian::STATUS_OPTIONS, true)) {
            $status = '';
        }

        $paginator = $reader->paginateDiscrepanciesFor($user, 10, $status, $search);

        if ($request->expectsJson() || $user->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            return response()->json([
                'data' => collect($paginator->items())
                    ->map(fn (Ketidaksesuaian $item): array => $reader->presentDiscrepancy($item, $user))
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
            ? 'direktur.ketidaksesuaian.index'
            : 'administrasi.ketidaksesuaian.index';

        return view($view, [
            'discrepancies' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function showDiscrepancy(
        Request $request,
        Ketidaksesuaian $ketidaksesuaian,
        GoodsReceivingReadService $reader
    ): JsonResponse|View {
        $user = $request->user();

        if ($request->expectsJson() || $user->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            return response()->json(
                $reader->presentDiscrepancy($ketidaksesuaian, $user)
            );
        }

        $projected = $reader->loadDiscrepancyFor($ketidaksesuaian, $user);

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.ketidaksesuaian.show'
            : 'administrasi.ketidaksesuaian.show';

        return view($view, [
            'discrepancy' => $projected,
        ]);
    }
}
