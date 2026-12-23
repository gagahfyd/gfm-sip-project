<?php

namespace App\Http\Controllers\Administrasi;

use App\Exceptions\Procurement\PurchaseOrderConcurrencyException;
use App\Exceptions\Procurement\PurchaseOrderNumberRetryExhaustedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StorePurchaseOrderRequest;
use App\Models\DetailPurchaseOrder;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Services\Procurement\PurchaseOrderReadService;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function create(Request $request, PurchaseOrderReadService $reader): View
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('create', PurchaseOrder::class);

        $eligibleTransactions = $reader->eligibleTransactionsForAdmin($user);
        $requestedTransactionId = (int) $request->query('transaksi', 0);
        $selectedTransaction = null;
        $selectionNotice = null;
        $vendorGroups = [];

        if ($requestedTransactionId > 0) {
            $selectedTransaction = $eligibleTransactions->firstWhere('id_transaksi', $requestedTransactionId);

            if ($selectedTransaction === null) {
                $selectionNotice = $reader->isFullyAllocatedEligibleTransaction($requestedTransactionId, $user)
                    ? 'Seluruh kebutuhan barang pada transaksi yang dipilih sudah terpenuhi dalam Purchase Order yang ada.'
                    : 'Transaksi yang dipilih tidak memenuhi syarat penerbitan PO (harus pengadaan barang dengan kontrak Valid).';
            } else {
                $vendorGroups = $reader->buildCreationVendorGroups($selectedTransaction, $user);
            }
        }

        return view('administrasi.purchase-order.create', [
            'eligibleTransactions' => $eligibleTransactions,
            'selectedTransaction' => $selectedTransaction,
            'selectionNotice' => $selectionNotice,
            'vendorGroups' => $vendorGroups,
        ]);
    }

    public function store(
        StorePurchaseOrderRequest $request,
        TransaksiPengadaan $transaksiPengadaan,
        PurchaseOrderService $service
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $requestedVendorId = isset($validated['id_vendor']) ? (int) $validated['id_vendor'] : null;

        try {
            $purchaseOrder = $service->create(
                $transaksiPengadaan,
                $request->user(),
                $validated['items'],
                $requestedVendorId
            );
        } catch (PurchaseOrderNumberRetryExhaustedException|PurchaseOrderConcurrencyException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 409);
            }

            return redirect()
                ->route('administrasi.purchase-order.create', ['transaksi' => $transaksiPengadaan->id_transaksi])
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_po' => $purchaseOrder->id_po,
                'nomor_po' => $purchaseOrder->nomor_po,
                'tanggal_po' => $purchaseOrder->tanggal_po?->toDateString(),
                'status_po' => $purchaseOrder->status_po,
                'id_transaksi' => $purchaseOrder->id_transaksi,
                'id_vendor' => $purchaseOrder->id_vendor,
                'id_pengguna' => $purchaseOrder->id_pengguna,
                'total_nilai' => $purchaseOrder->totalNilai(),
                'details' => $purchaseOrder->details->map(fn (DetailPurchaseOrder $detail): array => [
                    'id_detail_po' => $detail->id_detail_po,
                    'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                    'nama_barang' => $detail->nama_barang,
                    'spesifikasi' => $detail->spesifikasi,
                    'jumlah_pesan' => $detail->jumlah_pesan,
                    'satuan' => $detail->satuan,
                    'harga_beli' => $detail->harga_beli,
                    'subtotal' => $detail->subtotal(),
                ])->values()->all(),
            ], 201);
        }

        return redirect()
            ->route('purchase-order.show', $purchaseOrder)
            ->with('success', "Purchase Order {$purchaseOrder->nomor_po} berhasil diterbitkan.");
    }
}
