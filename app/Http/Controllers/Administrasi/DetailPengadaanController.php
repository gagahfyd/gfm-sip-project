<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StoreDetailPengadaanRequest;
use App\Http\Requests\Administrasi\UpdateDetailPengadaanRequest;
use App\Models\DetailPengadaan;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DetailPengadaanController extends Controller
{
 public function create(TransaksiPengadaan $transaksiPengadaan): View|RedirectResponse
 {
 $transaksiPengadaan->loadMissing('kontrak');

 if ($this->isLocked($transaksiPengadaan)) {
 return $this->lockedRedirect($transaksiPengadaan);
 }

 return view('administrasi.transaksi-pengadaan.detail-pengadaan.create', [
 'transaksi' => $transaksiPengadaan,
 'detail' => new DetailPengadaan([
 'persentase_markup' => DetailPengadaan::DEFAULT_MARKUP,
 ]),
 ]);
 }

 public function store(StoreDetailPengadaanRequest $request, TransaksiPengadaan $transaksiPengadaan): RedirectResponse
 {
 $detailPengadaan = DB::transaction(function () use ($request, $transaksiPengadaan) {
 $transaksi = $this->lockTransaksi($transaksiPengadaan);
 $this->ensureUnlocked($transaksi);

 $detail = $transaksi->details()->create(
 $this->withSellingPrice($request->validated(), DetailPengadaan::DEFAULT_MARKUP)
 );

 $transaksi->recalculateTotals();

 return $detail;
 });

 app(TransactionLifecycleService::class)->syncById((int) $transaksiPengadaan->getKey());

 return redirect()
 ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
 ->with('success', 'Detail pengadaan berhasil ditambahkan.');
 }

 public function show(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): View
 {
 $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);
 $transaksiPengadaan->loadMissing('kontrak');

 if ($transaksiPengadaan->jenis_pengadaan === 'barang') {
            $detailPengadaan->load([
                'penawaranVendor' => fn ($query) => $query
                    ->with('vendor')
                    ->orderBy('harga_penawaran')
                    ->orderBy('id_penawaran'),
            ]);
        }

        return view('administrasi.transaksi-pengadaan.detail-pengadaan.show', [
 'transaksi' => $transaksiPengadaan,
 'detail' => $detailPengadaan,
 ]);
 }

 public function edit(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): View|RedirectResponse
 {
 $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);
 $transaksiPengadaan->loadMissing('kontrak');

 if ($this->isLocked($transaksiPengadaan)) {
 return $this->lockedRedirect($transaksiPengadaan, $detailPengadaan);
 }

 return view('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [
 'transaksi' => $transaksiPengadaan,
 'detail' => $detailPengadaan,
 ]);
 }

 public function update(UpdateDetailPengadaanRequest $request, TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): RedirectResponse
 {
 $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);

 $detailPengadaan = DB::transaction(function () use ($request, $transaksiPengadaan, $detailPengadaan) {
 $transaksi = $this->lockTransaksi($transaksiPengadaan);
 $this->ensureUnlocked($transaksi);

 $detail = DetailPengadaan::query()
 ->whereKey($detailPengadaan->getKey())
 ->lockForUpdate()
 ->firstOrFail();

 abort_unless((int) $detail->id_transaksi === (int) $transaksi->id_transaksi, 404);

 $data = $request->validated();
 $this->ensurePricingFieldsEditable($detail, $data);

 $detail->update($this->withSellingPrice(
 $data,
 (float) $detail->persentase_markup
 ));

 $transaksi->recalculateTotals();

 return $detail;
 });

 app(TransactionLifecycleService::class)->syncById((int) $transaksiPengadaan->getKey());

 return redirect()
 ->route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
 ->with('success', 'Detail pengadaan berhasil diperbarui.');
 }

 public function destroy(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): RedirectResponse
 {
 $this->ensureBelongsToTransaction($transaksiPengadaan, $detailPengadaan);

 try {
 $error = DB::transaction(function () use ($transaksiPengadaan, $detailPengadaan) {
 $transaksi = $this->lockTransaksi($transaksiPengadaan);
 $this->ensureUnlocked($transaksi);

 $detail = DetailPengadaan::query()
 ->whereKey($detailPengadaan->getKey())
 ->lockForUpdate()
 ->firstOrFail();

 abort_unless((int) $detail->id_transaksi === (int) $transaksi->id_transaksi, 404);

 if ($detail->isReferencedByOperations()) {
 return 'Detail pengadaan tidak dapat dihapus karena sudah memiliki penawaran atau detail purchase order.';
 }

 $detail->delete();

 $transaksi->recalculateTotals();

 return null;
 });
 } catch (QueryException) {
 return back()->with('error', 'Detail pengadaan tidak dapat dihapus karena masih direferensikan oleh data lain.');
 }

 if ($error !== null) {
 return back()->with('error', $error);
 }

 return redirect()
 ->route('administrasi.transaksi-pengadaan.show', $transaksiPengadaan)
 ->with('success', 'Detail pengadaan berhasil dihapus.');
 }

 private function ensureBelongsToTransaction(TransaksiPengadaan $transaksiPengadaan, DetailPengadaan $detailPengadaan): void
 {
 abort_unless((int) $detailPengadaan->id_transaksi === (int) $transaksiPengadaan->id_transaksi, 404);
 }

 private function lockTransaksi(TransaksiPengadaan $transaksiPengadaan): TransaksiPengadaan
 {
 return TransaksiPengadaan::query()
 ->whereKey($transaksiPengadaan->getKey())
 ->lockForUpdate()
 ->firstOrFail();
 }

 private function ensureUnlocked(TransaksiPengadaan $transaksiPengadaan): void
 {
 $kontrak = $transaksiPengadaan->kontrak()->lockForUpdate()->first();

 if ($kontrak?->isLocked()) {
 abort(423, $kontrak->lockMessage());
 }
 }

 private function isLocked(TransaksiPengadaan $transaksiPengadaan): bool
 {
 return $transaksiPengadaan->kontrak?->isLocked() ?? false;
 }

 private function lockedRedirect(TransaksiPengadaan $transaksiPengadaan, ?DetailPengadaan $detailPengadaan = null): RedirectResponse
 {
 $route = $detailPengadaan
 ? route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksiPengadaan, $detailPengadaan])
 : route('administrasi.transaksi-pengadaan.show', $transaksiPengadaan);

 return redirect()->to($route)->with('error', $transaksiPengadaan->kontrak?->lockMessage());
 }

 private function ensurePricingFieldsEditable(DetailPengadaan $detail, array $data): void
 {
 $selectedOffer = $detail->penawaranVendor()
 ->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)
 ->lockForUpdate()
 ->first();

 if ($selectedOffer === null) {
 return;
 }

 $errors = [];

 if (array_key_exists('harga_beli', $data)
 && number_format(round((float) $data['harga_beli'], 2), 2, '.', '') !== number_format(round((float) $detail->harga_beli, 2), 2, '.', '')) {
 $errors['harga_beli'] = 'Harga beli tidak dapat diubah manual karena detail ini sudah memiliki penawaran vendor terpilih. Ubah harga melalui penawaran terpilih atau pilih penawaran pengganti.';
 }

 if (array_key_exists('jumlah', $data) && (int) $data['jumlah'] !== (int) $detail->jumlah) {
 $errors['jumlah'] = 'Jumlah tidak dapat diubah selama detail masih memiliki penawaran vendor terpilih.';
 }

 if ($errors !== []) {
 throw ValidationException::withMessages($errors);
 }
 }

 private function withSellingPrice(array $data, float $defaultMarkup): array
 {
 $markup = array_key_exists('persentase_markup', $data)
 ? (float) $data['persentase_markup']
 : $defaultMarkup;

 $markup = round($markup, 2);
 $hargaBeli = round((float) $data['harga_beli'], 2);

 $data['harga_beli'] = number_format($hargaBeli, 2, '.', '');
 $data['persentase_markup'] = number_format($markup, 2, '.', '');
 $data['harga_jual'] = TransaksiPengadaan::calculateUnitSellingPrice($hargaBeli, $markup);

 return $data;
 }
}
