<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Services\Documents\PdfDocumentService;
use App\Services\Procurement\PurchaseOrderReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseOrderReadController extends Controller
{
    public function index(Request $request, PurchaseOrderReadService $reader): JsonResponse|View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, [PurchaseOrder::STATUS_DITERBITKAN, PurchaseOrder::STATUS_DITERIMA], true)) {
            $status = '';
        }

        $paginator = $reader->paginateFor($user, 10, $search, $status);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => collect($paginator->items())
                    ->map(fn (PurchaseOrder $po): array => $reader->presentSummary($po, $user))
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

        $viewName = match ($user->role) {
            UserRole::ADMIN => 'administrasi.purchase-order.index',
            UserRole::DIREKTUR => 'direktur.purchase-order.index',
            UserRole::PENERIMA_LAPANGAN => 'lapangan.purchase-order.index',
        };

        return view($viewName, [
            'purchaseOrders' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(
        Request $request,
        PurchaseOrder $purchaseOrder,
        PurchaseOrderReadService $reader
    ): JsonResponse|View {
        $user = $request->user();

        if ($request->expectsJson()) {
            return response()->json(
                $reader->presentDetail($purchaseOrder, $user)
            );
        }

        $viewName = match ($user->role) {
            UserRole::ADMIN => 'administrasi.purchase-order.show',
            UserRole::DIREKTUR => 'direktur.purchase-order.show',
            UserRole::PENERIMA_LAPANGAN => 'lapangan.purchase-order.show',
        };

        return view($viewName, [
            'purchaseOrder' => $reader->loadFor($purchaseOrder, $user),
        ]);
    }

    public function pdf(
        Request $request,
        PurchaseOrder $purchaseOrder,
        PdfDocumentService $pdfs
    ): Response {
        Gate::forUser($request->user())->authorize('view', $purchaseOrder);

        $binary = $pdfs->renderPurchaseOrder($purchaseOrder);
        $filename = $pdfs->safeFilename('PO', $purchaseOrder->nomor_po);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
