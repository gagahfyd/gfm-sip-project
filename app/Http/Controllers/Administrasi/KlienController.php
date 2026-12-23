<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\KlienRequest;
use App\Models\Klien;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KlienController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $klien = Klien::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama_perusahaan', 'like', "%{$search}%");
            })
            ->orderBy('nama_perusahaan')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.klien.index', [
            'klien' => $klien,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('administrasi.klien.create', [
            'klien' => new Klien(),
        ]);
    }

    public function store(KlienRequest $request): JsonResponse|RedirectResponse
    {
        $klien = Klien::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id_klien' => $klien->id_klien,
                'nama_perusahaan' => $klien->nama_perusahaan,
                'alamat' => $klien->alamat,
                'nama_kontak' => $klien->nama_kontak,
                'nomor_telepon' => $klien->nomor_telepon,
                'email' => $klien->email,
            ], 201);
        }

        return redirect()
            ->route('administrasi.klien.show', $klien)
            ->with('success', 'Data klien berhasil ditambahkan.');
    }

    public function show(Klien $klien): View
    {
        $klien->loadCount('transaksi');

        return view('administrasi.klien.show', [
            'klien' => $klien,
        ]);
    }

    public function edit(Klien $klien): View
    {
        return view('administrasi.klien.edit', [
            'klien' => $klien,
        ]);
    }

    public function update(KlienRequest $request, Klien $klien): RedirectResponse
    {
        $klien->update($request->validated());

        return redirect()
            ->route('administrasi.klien.show', $klien)
            ->with('success', 'Data klien berhasil diperbarui.');
    }

    public function destroy(Klien $klien): RedirectResponse
    {
        if ($klien->transaksi()->exists()) {
            return back()->with('error', 'Klien tidak dapat dihapus karena masih direferensikan oleh transaksi pengadaan.');
        }

        try {
            $klien->delete();
        } catch (QueryException) {
            return back()->with('error', 'Klien tidak dapat dihapus karena masih digunakan pada data transaksi.');
        }

        return redirect()
            ->route('administrasi.klien.index')
            ->with('success', 'Data klien berhasil dihapus.');
    }
}
