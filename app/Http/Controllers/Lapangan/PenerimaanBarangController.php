<?php

namespace App\Http\Controllers\Lapangan;

use App\Exceptions\Receiving\GoodsReceivingConcurrencyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lapangan\StorePenerimaanBarangRequest;
use App\Models\DetailPenerimaan;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Services\Procurement\PurchaseOrderReadService;
use App\Services\Receiving\GoodsReceivingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PenerimaanBarangController extends Controller
{
    public function create(
        Request $request,
        PurchaseOrder $purchaseOrder,
        PurchaseOrderReadService $poReader
    ): View|RedirectResponse {
        $user = $request->user();
        Gate::forUser($user)->authorize('create', PenerimaanBarang::class);

        $projectedPo = $poReader->loadFor($purchaseOrder, $user);

        if ($projectedPo->status_po !== PurchaseOrder::STATUS_DITERBITKAN
            || PenerimaanBarang::query()->where('id_po', $projectedPo->id_po)->exists()) {
            return redirect()
                ->route('purchase-order.show', $projectedPo)
                ->with('error', 'Purchase Order ini sudah diterima atau tidak dapat dicatat penerimaannya.');
        }

        return view('lapangan.penerimaan.create', [
            'purchaseOrder' => $projectedPo,
        ]);
    }

    public function store(
        StorePenerimaanBarangRequest $request,
        PurchaseOrder $purchaseOrder,
        GoodsReceivingService $service
    ): RedirectResponse|JsonResponse {
        try {
            $penerimaan = $service->record($purchaseOrder, $request->user(), $request->validated());
        } catch (GoodsReceivingConcurrencyException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 409);
            }

            return redirect()
                ->route('lapangan.penerimaan.create', $purchaseOrder)
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_penerimaan' => $penerimaan->id_penerimaan,
                'id_po' => $penerimaan->id_po,
                'id_pengguna' => $penerimaan->id_pengguna,
                'nomor_surat_jalan' => $penerimaan->nomor_surat_jalan,
                'tanggal_terima' => $penerimaan->tanggal_terima?->toDateString(),
                'catatan_pemeriksaan' => $penerimaan->catatan_pemeriksaan,
                'status_penerimaan' => $penerimaan->status_penerimaan,
                'status_po' => PurchaseOrder::STATUS_DITERIMA,
                'details' => $penerimaan->details->map(fn (DetailPenerimaan $detail): array => [
                    'id_detail_penerimaan' => $detail->id_detail_penerimaan,
                    'id_detail_po' => $detail->id_detail_po,
                    'jumlah_diterima' => $detail->jumlah_diterima,
                    'kondisi_barang' => $detail->kondisi_barang,
                    'hasil_pemeriksaan' => $detail->hasil_pemeriksaan,
                    'catatan' => $detail->catatan,
                    'ketidaksesuaian' => $detail->ketidaksesuaian->map(fn (Ketidaksesuaian $disc): array => [
                        'id_ketidaksesuaian' => $disc->id_ketidaksesuaian,
                        'jenis_ketidaksesuaian' => $disc->jenis_ketidaksesuaian,
                        'jumlah_bermasalah' => $disc->jumlah_bermasalah,
                        'deskripsi' => $disc->deskripsi,
                        'tanggal_catat' => $disc->tanggal_catat?->toDateString(),
                        'status' => $disc->status,
                    ])->values()->all(),
                ])->values()->all(),
            ], 201);
        }

        return redirect()
            ->route('penerimaan-barang.show', $penerimaan)
            ->with('success', 'Penerimaan barang berhasil dicatat.');
    }
}
