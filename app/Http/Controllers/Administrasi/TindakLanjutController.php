<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StoreTindakLanjutRequest;
use App\Http\Requests\Administrasi\UpdateTindakLanjutStatusRequest;
use App\Models\Ketidaksesuaian;
use App\Models\TindakLanjut;
use App\Services\Receiving\DiscrepancyFollowUpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TindakLanjutController extends Controller
{
    public function store(
        StoreTindakLanjutRequest $request,
        Ketidaksesuaian $ketidaksesuaian,
        DiscrepancyFollowUpService $service
    ): RedirectResponse|JsonResponse {
        $followUp = $service->create($ketidaksesuaian, $request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id_tindak_lanjut' => $followUp->id_tindak_lanjut,
                'id_ketidaksesuaian' => $followUp->id_ketidaksesuaian,
                'id_pengguna' => $followUp->id_pengguna,
                'jenis_tindak_lanjut' => $followUp->jenis_tindak_lanjut,
                'tanggal_tindak_lanjut' => $followUp->tanggal_tindak_lanjut?->toDateString(),
                'hasil_tindak_lanjut' => $followUp->hasil_tindak_lanjut,
                'status' => $followUp->status,
                'keterangan' => $followUp->keterangan,
                'status_ketidaksesuaian' => $followUp->ketidaksesuaian?->status,
            ], 201);
        }

        return redirect()
            ->route('ketidaksesuaian.show', $ketidaksesuaian)
            ->with('success', 'Tindak lanjut berhasil dicatat.');
    }

    public function updateStatus(
        UpdateTindakLanjutStatusRequest $request,
        TindakLanjut $tindakLanjut,
        DiscrepancyFollowUpService $service
    ): RedirectResponse|JsonResponse {
        $updated = $service->updateStatus($tindakLanjut, $request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id_tindak_lanjut' => $updated->id_tindak_lanjut,
                'id_ketidaksesuaian' => $updated->id_ketidaksesuaian,
                'status' => $updated->status,
                'hasil_tindak_lanjut' => $updated->hasil_tindak_lanjut,
                'keterangan' => $updated->keterangan,
                'status_ketidaksesuaian' => $updated->ketidaksesuaian?->status,
            ]);
        }

        return redirect()
            ->route('ketidaksesuaian.show', $updated->id_ketidaksesuaian)
            ->with('success', 'Status tindak lanjut berhasil diperbarui menjadi Selesai.');
    }

    public function completeDiscrepancy(
        Request $request,
        Ketidaksesuaian $ketidaksesuaian,
        DiscrepancyFollowUpService $service
    ): RedirectResponse|JsonResponse {
        $resolved = $service->completeDiscrepancy($ketidaksesuaian, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'id_ketidaksesuaian' => $resolved->id_ketidaksesuaian,
                'status' => $resolved->status,
            ]);
        }

        return redirect()
            ->route('ketidaksesuaian.show', $resolved)
            ->with('success', 'Ketidaksesuaian berhasil ditandai Selesai.');
    }
}
