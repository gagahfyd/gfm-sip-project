<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\VendorRequest;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $vendor = Vendor::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama_vendor', 'like', "%{$search}%");
            })
            ->orderBy('nama_vendor')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.vendor.index', [
            'vendor' => $vendor,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('administrasi.vendor.create', [
            'vendor' => new Vendor(),
        ]);
    }

    public function store(VendorRequest $request): JsonResponse|RedirectResponse
    {
        $vendor = Vendor::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id_vendor' => $vendor->id_vendor,
                'nama_vendor' => $vendor->nama_vendor,
                'alamat' => $vendor->alamat,
                'nama_kontak' => $vendor->nama_kontak,
                'nomor_telepon' => $vendor->nomor_telepon,
                'email' => $vendor->email,
            ], 201);
        }

        return redirect()
            ->route('administrasi.vendor.show', $vendor)
            ->with('success', 'Data vendor berhasil ditambahkan.');
    }

    public function show(Vendor $vendor): View
    {
        $vendor->loadCount(['penawaranVendor', 'purchaseOrders']);

        return view('administrasi.vendor.show', [
            'vendor' => $vendor,
        ]);
    }

    public function edit(Vendor $vendor): View
    {
        return view('administrasi.vendor.edit', [
            'vendor' => $vendor,
        ]);
    }

    public function update(VendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $vendor->update($request->validated());

        return redirect()
            ->route('administrasi.vendor.show', $vendor)
            ->with('success', 'Data vendor berhasil diperbarui.');
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        if ($vendor->penawaranVendor()->exists() || $vendor->purchaseOrders()->exists()) {
            return back()->with('error', 'Vendor tidak dapat dihapus karena masih direferensikan oleh penawaran vendor atau purchase order.');
        }

        try {
            $vendor->delete();
        } catch (QueryException) {
            return back()->with('error', 'Vendor tidak dapat dihapus karena masih digunakan pada data transaksi.');
        }

        return redirect()
            ->route('administrasi.vendor.index')
            ->with('success', 'Data vendor berhasil dihapus.');
    }
}
