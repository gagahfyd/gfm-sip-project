<?php

namespace App\Services\Procurement;

use App\Models\DetailPenerimaan;
use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Kontrak;
use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Services\Finance\InvoiceIssuanceService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class TransactionLifecycleService
{
    public function syncById(int $transaksiId): ?TransaksiPengadaan
    {
        $validKontrak = Kontrak::query()
            ->where('id_transaksi', $transaksiId)
            ->where('status_kontrak', 'valid')
            ->whereNotNull('tanggal_validasi')
            ->first();

        if ($validKontrak !== null) {
            app(InvoiceIssuanceService::class)->ensureIssuedForValidContract($validKontrak);
        }

        return DB::transaction(function () use ($transaksiId): ?TransaksiPengadaan {
            $locked = TransaksiPengadaan::query()
                ->whereKey($transaksiId)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return null;
            }

            $targetStatus = $this->deriveStatus($locked);

            if ($locked->status_transaksi !== $targetStatus) {
                $locked->status_transaksi = $targetStatus;
                $locked->save();
            }

            return $locked;
        });
    }

    public function sync(TransaksiPengadaan $transaksi): TransaksiPengadaan
    {
        return $this->syncById((int) $transaksi->getKey()) ?? $transaksi;
    }

    public function deriveStatus(TransaksiPengadaan $transaksi): string
    {
        // Preserve terminal statuses: never silently reopen completed or cancelled transactions.
        if ($transaksi->status_transaksi === TransaksiPengadaan::STATUS_DIBATALKAN) {
            return TransaksiPengadaan::STATUS_DIBATALKAN;
        }

        if ($transaksi->status_transaksi === TransaksiPengadaan::STATUS_SELESAI) {
            return TransaksiPengadaan::STATUS_SELESAI;
        }

        $kontrak = Kontrak::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->first();

        if ($kontrak?->status_kontrak === 'dibatalkan') {
            return TransaksiPengadaan::STATUS_DIBATALKAN;
        }

        if ($this->isComplete($transaksi, $kontrak)) {
            return TransaksiPengadaan::STATUS_SELESAI;
        }

        if ($this->hasProcurementActivity($transaksi, $kontrak)) {
            return TransaksiPengadaan::STATUS_DIPROSES;
        }

        return TransaksiPengadaan::STATUS_DRAFT;
    }

    private function hasProcurementActivity(TransaksiPengadaan $transaksi, ?Kontrak $kontrak): bool
    {
        if ($kontrak !== null) {
            return true;
        }

        if (DetailPengadaan::query()->where('id_transaksi', $transaksi->id_transaksi)->exists()) {
            return true;
        }

        if (PurchaseOrder::query()->where('id_transaksi', $transaksi->id_transaksi)->exists()) {
            return true;
        }

        return Pks::query()->where('id_transaksi', $transaksi->id_transaksi)->exists();
    }

    private function isComplete(TransaksiPengadaan $transaksi, ?Kontrak $kontrak): bool
    {
        if ($kontrak === null || $kontrak->status_kontrak !== 'valid') {
            return false;
        }

        $details = DetailPengadaan::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->get(['id_detail_pengadaan', 'jumlah']);

        if ($details->isEmpty()) {
            return false;
        }

        if (! $this->isFinancialObligationComplete($kontrak)) {
            return false;
        }

        if ($transaksi->jenis_pengadaan === 'barang') {
            return $this->isGoodsObligationComplete($transaksi, $details);
        }

        if ($transaksi->jenis_pengadaan === 'jasa') {
            return $this->isServiceObligationComplete($transaksi, $details);
        }

        return false;
    }

    private function isFinancialObligationComplete(Kontrak $kontrak): bool
    {
        $invoice = Invoice::query()
            ->where('id_kontrak', $kontrak->id_kontrak)
            ->with(['pembayaran.kuitansi'])
            ->first();

        if ($invoice === null || $invoice->status_invoice !== 'lunas') {
            return false;
        }

        $totalTagihanCents = Money::toCents($invoice->total_tagihan);
        $totalTerbayarCents = Money::toCents($invoice->total_terbayar);

        if ($totalTagihanCents <= 0 || $totalTerbayarCents < $totalTagihanCents) {
            return false;
        }

        $payments = $invoice->pembayaran;

        if ($payments->isEmpty()) {
            return false;
        }

        $recordedSumCents = 0;

        foreach ($payments as $payment) {
            if ($payment->kuitansi === null) {
                return false;
            }

            $recordedSumCents += Money::toCents($payment->jumlah_pembayaran);
        }

        return $recordedSumCents >= $totalTagihanCents;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DetailPengadaan>  $details
     */
    private function isGoodsObligationComplete(TransaksiPengadaan $transaksi, $details): bool
    {
        $pos = PurchaseOrder::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->with([
                'details:id_detail_po,id_po,id_detail_pengadaan,jumlah_pesan',
                'penerimaanBarang.details.ketidaksesuaian.tindakLanjut',
            ])
            ->get();

        if ($pos->isEmpty()) {
            return false;
        }

        // 1. Every requirement detail must be fully ordered across the transaction's POs.
        $orderedByDetail = DetailPurchaseOrder::query()
            ->whereIn('id_po', $pos->pluck('id_po'))
            ->selectRaw('id_detail_pengadaan, SUM(jumlah_pesan) as total_ordered')
            ->groupBy('id_detail_pengadaan')
            ->pluck('total_ordered', 'id_detail_pengadaan');

        foreach ($details as $detail) {
            $ordered = (int) ($orderedByDetail[$detail->id_detail_pengadaan] ?? 0);

            if ($ordered < (int) $detail->jumlah) {
                return false;
            }
        }

        // 2. Every PO must be received and every PO line must be inspected; all discrepancies & follow-ups closed.
        foreach ($pos as $po) {
            if ($po->status_po !== PurchaseOrder::STATUS_DITERIMA) {
                return false;
            }

            $receipt = $po->penerimaanBarang;

            if ($receipt === null || $po->details->isEmpty()) {
                return false;
            }

            $receivedByDetailPo = $receipt->details->keyBy('id_detail_po');

            foreach ($po->details as $detailPo) {
                /** @var DetailPenerimaan|null $detailReceipt */
                $detailReceipt = $receivedByDetailPo->get($detailPo->id_detail_po);

                if ($detailReceipt === null) {
                    return false;
                }

                foreach ($detailReceipt->ketidaksesuaian as $discrepancy) {
                    if ($discrepancy->status !== Ketidaksesuaian::STATUS_SELESAI) {
                        return false;
                    }

                    if ($discrepancy->tindakLanjut->isEmpty()) {
                        return false;
                    }

                    $hasOpenFollowUp = $discrepancy->tindakLanjut->contains(
                        fn (TindakLanjut $followUp): bool => $followUp->status !== TindakLanjut::STATUS_SELESAI
                    );

                    if ($hasOpenFollowUp) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DetailPengadaan>  $details
     */
    private function isServiceObligationComplete(TransaksiPengadaan $transaksi, $details): bool
    {
        $requiredWorkers = (int) $details->sum('jumlah');

        if ($requiredWorkers <= 0) {
            return false;
        }

        $pksList = Pks::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->with('penempatanSdm')
            ->get();

        if ($pksList->count() < $requiredWorkers) {
            return false;
        }

        foreach ($pksList as $pks) {
            if ($pks->status_pks !== Pks::STATUS_DITANDATANGANI
                || ! is_string($pks->file_pks)
                || $pks->file_pks === ''
                || $pks->tanggal_penandatanganan === null) {
                return false;
            }

            $placement = $pks->penempatanSdm;

            if ($placement === null
                || $placement->status_penempatan !== PenempatanSdm::STATUS_SELESAI
                || $placement->tanggal_selesai === null) {
                return false;
            }
        }

        return true;
    }
}
