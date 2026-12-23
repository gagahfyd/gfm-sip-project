<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\TenagaKerjaRequest;
use App\Models\TenagaKerja;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenagaKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $tenagaKerja = TenagaKerja::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama', 'like', "%{$search}%");
            })
            ->when(in_array($status, ['tersedia', 'ditempatkan', 'tidak_aktif'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.tenaga-kerja.index', [
            'tenagaKerja' => $tenagaKerja,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('administrasi.tenaga-kerja.create', [
            'tenagaKerja' => new TenagaKerja(['status' => 'tersedia']),
        ]);
    }

    public function store(TenagaKerjaRequest $request): JsonResponse|RedirectResponse
    {
        $tenagaKerja = TenagaKerja::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id_tenaga_kerja' => $tenagaKerja->id_tenaga_kerja,
                'nama' => $tenagaKerja->nama,
                'keahlian' => $tenagaKerja->keahlian,
                'status' => $tenagaKerja->status,
                'nomor_telepon' => $tenagaKerja->nomor_telepon,
                'alamat' => $tenagaKerja->alamat,
            ], 201);
        }

        return redirect()
            ->route('administrasi.tenaga-kerja.show', $tenagaKerja)
            ->with('success', 'Data tenaga kerja berhasil ditambahkan.');
    }

    public function show(TenagaKerja $tenagaKerja): View
    {
        $tenagaKerja->loadCount('pks');

        return view('administrasi.tenaga-kerja.show', [
            'tenagaKerja' => $tenagaKerja,
        ]);
    }

    public function edit(TenagaKerja $tenagaKerja): View
    {
        return view('administrasi.tenaga-kerja.edit', [
            'tenagaKerja' => $tenagaKerja,
        ]);
    }

    public function update(TenagaKerjaRequest $request, TenagaKerja $tenagaKerja): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($tenagaKerja, $validated): void {
            $lockedWorker = TenagaKerja::query()
                ->whereKey($tenagaKerja->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (($validated['status'] ?? null) !== TenagaKerja::STATUS_DITEMPATKAN
                && $lockedWorker->hasActivePlacement()) {
                throw ValidationException::withMessages([
                    'status' => 'Status tenaga kerja tidak dapat diubah dari Ditempatkan selama masih memiliki penempatan yang sedang berlangsung.',
                ]);
            }

            $lockedWorker->update($validated);
        });

        return redirect()
            ->route('administrasi.tenaga-kerja.show', $tenagaKerja)
            ->with('success', 'Data tenaga kerja berhasil diperbarui.');
    }

    public function destroy(TenagaKerja $tenagaKerja): RedirectResponse
    {
        if ($tenagaKerja->pks()->exists()) {
            return back()->with('error', 'Tenaga kerja tidak dapat dihapus karena masih terikat pada PKS.');
        }

        try {
            $tenagaKerja->delete();
        } catch (QueryException) {
            return back()->with('error', 'Tenaga kerja tidak dapat dihapus karena masih direferensikan oleh data lain.');
        }

        return redirect()
            ->route('administrasi.tenaga-kerja.index')
            ->with('success', 'Data tenaga kerja berhasil dihapus.');
    }
}
