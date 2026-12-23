<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workforce\CompletePenempatanSdmRequest;
use App\Http\Requests\Workforce\StorePenempatanSdmRequest;
use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Services\Workforce\PenempatanSdmReadService;
use App\Services\Workforce\PenempatanSdmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PenempatanSdmController extends Controller
{
    public function create(Request $request): View
    {
        Gate::forUser($request->user())->authorize('create', PenempatanSdm::class);

        $eligiblePks = Pks::query()
            ->select(['id_pks', 'id_transaksi', 'id_tenaga_kerja', 'nomor_pks', 'tanggal_penandatanganan', 'status_pks'])
            ->with([
                'transaksi:id_transaksi,nomor_transaksi,nama_proyek',
                'tenagaKerja:id_tenaga_kerja,nama,keahlian,status',
            ])
            ->where('status_pks', Pks::STATUS_DITANDATANGANI)
            ->whereDoesntHave('penempatanSdm')
            ->whereHas('tenagaKerja', fn ($query) => $query->where('status', '!=', TenagaKerja::STATUS_TIDAK_AKTIF))
            ->orderByDesc('id_pks')
            ->get();

        $selectedPksId = (int) $request->query('pks', old('id_pks', $eligiblePks->first()?->id_pks ?? 0));

        return view('administrasi.penempatan-sdm.create', [
            'eligiblePks' => $eligiblePks,
            'selectedPksId' => $selectedPksId,
        ]);
    }

    public function store(
        StorePenempatanSdmRequest $request,
        Pks $pks,
        PenempatanSdmService $service,
        PenempatanSdmReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('create', PenempatanSdm::class);

        $placement = $service->create($pks, $request->validated());

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($placement, $request->user()), 201);
        }

        return redirect()
            ->route('penempatan-sdm.show', $placement)
            ->with('success', 'Penempatan SDM berhasil dibuat dengan status Direncanakan.');
    }

    public function activate(
        Request $request,
        PenempatanSdm $penempatanSdm,
        PenempatanSdmService $service,
        PenempatanSdmReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('activate', $penempatanSdm);

        $updated = $service->activate($penempatanSdm);

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($updated, $request->user()));
        }

        return redirect()
            ->route('penempatan-sdm.show', $updated)
            ->with('success', 'Penempatan SDM berhasil diaktifkan menjadi Berlangsung.');
    }

    public function complete(
        CompletePenempatanSdmRequest $request,
        PenempatanSdm $penempatanSdm,
        PenempatanSdmService $service,
        PenempatanSdmReadService $reader
    ): JsonResponse|RedirectResponse {
        Gate::forUser($request->user())->authorize('complete', $penempatanSdm);

        $validated = $request->validated();
        $updated = $service->complete($penempatanSdm, $validated['tanggal_selesai'] ?? null);

        if ($request->expectsJson()) {
            return response()->json($reader->presentDetail($updated, $request->user()));
        }

        return redirect()
            ->route('penempatan-sdm.show', $updated)
            ->with('success', 'Penempatan SDM berhasil ditandai Selesai.');
    }
}
