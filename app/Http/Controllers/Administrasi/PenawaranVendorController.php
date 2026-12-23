<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StorePenawaranVendorRequest;
use App\Http\Requests\Administrasi\UpdatePenawaranVendorRequest;
use App\Models\DetailPengadaan;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenawaranVendorController extends Controller
{
    public function create(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): View|RedirectResponse
    {
        $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);
        $this->ensureGoodsProcurement($transaksiPengadaan);

        if ($redirect = $this->lockedRedirect($transaksiPengadaan, $detailPengadaan)) {
            return $redirect;
        }

        return view('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [
            'transaksi' => $transaksiPengadaan,
            'detail' => $detailPengadaan,
            'penawaran' => new PenawaranVendor([
                'tanggal_penawaran' => now()->toDateString(),
                'jumlah_ditawarkan' => $detailPengadaan->jumlah,
            ]),
            'vendorList' => $this->eligibleVendors(),
        ]);
    }

    public function store(StorePenawaranVendorRequest $request, TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $transaksiPengadaan, $detailPengadaan): void {
            $transaksi = $this->lockTransaksi($transaksiPengadaan);
            $this->ensureGoodsProcurement($transaksi);
            $this->ensureUnlocked($transaksi);
            $detail = $this->lockDetail($transaksi, $detailPengadaan);

            $this->ensureVendorUnique($detail, (int) $data['id_vendor']);

            $detail->penawaranVendor()->create([
                ...$data,
                'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
            ]);
        });

        return redirect()
            ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
            ->with('success', 'Penawaran vendor berhasil ditambahkan.');
    }

    public function edit(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan, PenawaranVendor $penawaranVendor): View|RedirectResponse
    {
        $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);
        $this->ensureOfferBelongsToDetail($detailPengadaan, $penawaranVendor);
        $this->ensureGoodsProcurement($transaksiPengadaan);

        if ($redirect = $this->lockedRedirect($transaksiPengadaan, $detailPengadaan)) {
            return $redirect;
        }

        return view('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [
            'transaksi' => $transaksiPengadaan,
            'detail' => $detailPengadaan,
            'penawaran' => $penawaranVendor,
            'vendorList' => $this->eligibleVendors(),
        ]);
    }

    public function update(UpdatePenawaranVendorRequest $request, TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan, PenawaranVendor $penawaranVendor): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $transaksiPengadaan, $detailPengadaan, $penawaranVendor): void {
            $transaksi = $this->lockTransaksi($transaksiPengadaan);
            $this->ensureGoodsProcurement($transaksi);
            $this->ensureUnlocked($transaksi);
            $detail = $this->lockDetail($transaksi, $detailPengadaan);

            $offer = $detail->penawaranVendor()
                ->whereKey($penawaranVendor->id_penawaran)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureVendorUnique($detail, (int) $data['id_vendor'], (int) $offer->id_penawaran);

            $offer->update($data);

            if ($offer->isSelected()) {
                $this->syncDetailPrice($transaksi, $detail, $offer);
            }
        });

        return redirect()
            ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
            ->with('success', 'Penawaran vendor berhasil diperbarui.');
    }

    public function destroy(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan, PenawaranVendor $penawaranVendor): RedirectResponse
    {
        $error = DB::transaction(function () use ($transaksiPengadaan, $detailPengadaan, $penawaranVendor): ?string {
            $transaksi = $this->lockTransaksi($transaksiPengadaan);
            $this->ensureGoodsProcurement($transaksi);
            $this->ensureUnlocked($transaksi);
            $detail = $this->lockDetail($transaksi, $detailPengadaan);

            $offer = $detail->penawaranVendor()
                ->whereKey($penawaranVendor->id_penawaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($offer->isSelected()) {
                return 'Penawaran terpilih tidak dapat dihapus sebelum Admin memilih penawaran pengganti.';
            }

            $offer->delete();

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()
            ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
            ->with('success', 'Penawaran vendor berhasil dihapus.');
    }

    public function pilih(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan, PenawaranVendor $penawaranVendor): RedirectResponse
    {
        DB::transaction(function () use ($transaksiPengadaan, $detailPengadaan, $penawaranVendor): void {
            $transaksi = $this->lockTransaksi($transaksiPengadaan);
            $this->ensureGoodsProcurement($transaksi);
            $this->ensureUnlocked($transaksi);
            $detail = $this->lockDetail($transaksi, $detailPengadaan);

            $offer = $detail->penawaranVendor()
                ->whereKey($penawaranVendor->id_penawaran)
                ->lockForUpdate()
                ->firstOrFail();

            $detail->penawaranVendor()->update([
                'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
            ]);

            $offer->update([
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ]);

            $this->syncDetailPrice($transaksi, $detail, $offer);
        });

        return redirect()
            ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
            ->with('success', 'Penawaran vendor dipilih. Harga beli detail telah diperbarui.');
    }

    private function syncDetailPrice(TransaksiPengadaan $transaksi, DetailPengadaan $detail, PenawaranVendor $offer): void
    {
        $hargaBeli = round((float) $offer->harga_penawaran, 2);

        $detail->update([
            'harga_beli' => number_format($hargaBeli, 2, '.', ''),
            'harga_jual' => TransaksiPengadaan::calculateUnitSellingPrice(
                $hargaBeli,
                (float) $detail->persentase_markup
            ),
        ]);

        $transaksi->recalculateTotals();
    }

    private function ensureVendorUnique(DetailPengadaan $detail, int $idVendor, ?int $ignorePenawaranId = null): void
    {
        $query = $detail->penawaranVendor()->where('id_vendor', $idVendor);

        if ($ignorePenawaranId !== null) {
            $query->where('id_penawaran', '!=', $ignorePenawaranId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'id_vendor' => 'Vendor ini sudah memiliki penawaran pada detail pengadaan tersebut.',
            ]);
        }
    }

    private function eligibleVendors(): Collection
    {
        return Vendor::query()
            ->orderBy('nama_vendor')
            ->get();
    }

    private function lockTransaksi(TransaksiPengadaan $transaksiPengadaan): TransaksiPengadaan
    {
        return TransaksiPengadaan::query()
            ->whereKey($transaksiPengadaan->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockDetail(TransaksiPengadaan $transaksi, DetailPengadaan $detailPengadaan): DetailPengadaan
    {
        $detail = DetailPengadaan::query()
            ->whereKey($detailPengadaan->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless((int) $detail->id_transaksi === (int) $transaksi->id_transaksi, 404);

        return $detail;
    }

    private function ensureUnlocked(TransaksiPengadaan $transaksi): void
    {
        $kontrak = $transaksi->kontrak()->lockForUpdate()->first();

        if ($kontrak?->isLocked()) {
            abort(423, $kontrak->lockMessage());
        }
    }

    private function lockedRedirect(TransaksiPengadaan $transaksi, DetailPengadaan $detail): ?RedirectResponse
    {
        $transaksi->loadMissing('kontrak');

        if (! $transaksi->kontrak?->isLocked()) {
            return null;
        }

        return redirect()
            ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])
            ->with('error', $transaksi->kontrak->lockMessage());
    }

    private function ensureGoodsProcurement(TransaksiPengadaan $transaksi): void
    {
        abort_unless(
            $transaksi->jenis_pengadaan === 'barang',
            403,
            'Penawaran vendor hanya berlaku untuk pengadaan barang.'
        );
    }

    private function ensureBelongsToTransaction(TransaksiPengadaan $transaksi, DetailPengadaan $detail): void
    {
        abort_unless((int) $detail->id_transaksi === (int) $transaksi->id_transaksi, 404);
    }

    private function ensureOfferBelongsToDetail(DetailPengadaan $detail, PenawaranVendor $offer): void
    {
        abort_unless((int) $offer->id_detail_pengadaan === (int) $detail->id_detail_pengadaan, 404);
    }
}
