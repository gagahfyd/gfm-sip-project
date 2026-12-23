<?php

namespace App\Http\Controllers\Direktur;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workforce\RejectPksRequest;
use App\Models\Pks;
use App\Services\Workforce\PksService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PksApprovalController extends Controller
{
    public function approve(Request $request, Pks $pks, PksService $service): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('reviewApproval', $pks);

        $approved = $service->approve($pks, $request->user());

        return redirect()
            ->route('pks.show', $approved)
            ->with('success', "PKS {$approved->nomor_pks} disetujui. Dokumen PDF bertanda tangan Direktur siap diunduh.");
    }

    public function reject(RejectPksRequest $request, Pks $pks, PksService $service): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('reviewApproval', $pks);

        $rejected = $service->reject($pks, (string) $request->validated('catatan_penolakan'));

        return redirect()
            ->route('pks.show', $rejected)
            ->with('success', 'PKS ditolak. Alasan penolakan telah dicatat untuk Admin.');
    }
}
