<?php

namespace App\Http\Controllers\Workforce;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\PenempatanSdm;
use App\Services\Workforce\PenempatanSdmReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenempatanSdmReadController extends Controller
{
    public function index(Request $request, PenempatanSdmReadService $reader): JsonResponse|View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, PenempatanSdm::STATUS_OPTIONS, true)) {
            $status = '';
        }

        $paginator = $reader->paginateFor($user, 10, $search, $status);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => collect($paginator->items())
                    ->map(fn (PenempatanSdm $item): array => $reader->presentSummary($item, $user))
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
            ? 'direktur.penempatan-sdm.index'
            : 'administrasi.penempatan-sdm.index';

        return view($view, [
            'placements' => $paginator,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(
        Request $request,
        PenempatanSdm $penempatanSdm,
        PenempatanSdmReadService $reader
    ): JsonResponse|View {
        $user = $request->user();

        if ($request->expectsJson()) {
            return response()->json(
                $reader->presentDetail($penempatanSdm, $user)
            );
        }

        $view = $user->hasRole(UserRole::DIREKTUR)
            ? 'direktur.penempatan-sdm.show'
            : 'administrasi.penempatan-sdm.show';

        return view($view, [
            'placement' => $reader->loadFor($penempatanSdm, $user),
        ]);
    }
}
