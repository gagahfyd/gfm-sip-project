<?php

namespace App\Services\Documents;

use App\Models\Invoice;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Support\Money;
use App\Support\PaymentSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PdfDocumentService
{
    public const STAGE_FULL = 'lunas';

    public const STAGE_DP = 'dp';

    public const STAGE_PELUNASAN = 'pelunasan';

    public function renderPurchaseOrder(PurchaseOrder $purchaseOrder): string
    {
        $purchaseOrder->loadMissing([
            'vendor',
            'details' => fn ($query) => $query->select([
                'id_detail_po',
                'id_po',
                'id_detail_pengadaan',
                'nama_barang',
                'spesifikasi',
                'jumlah_pesan',
                'satuan',
            ])->with('detailPengadaan:id_detail_pengadaan,keterangan'),
        ]);

        return $this->renderHtml('documents.pdf.purchase-order', [
            'company' => config('company'),
            'assets' => $this->companyAssets(),
            'po' => $purchaseOrder,
        ], 'a4', 'portrait');
    }

    public function renderContract(Kontrak $kontrak): string
    {
        $kontrak->loadMissing([
            'transaksi.klien',
            'transaksi.details' => fn ($query) => $query->orderBy('id_detail_pengadaan'),
            'pengguna',
        ]);

        $paymentSchedule = null;

        try {
            $paymentSchedule = PaymentSchedule::forTransaction($kontrak->transaksi);
        } catch (DomainException) {
            $paymentSchedule = null;
        }

        $showDirectorSignature = in_array($kontrak->status_kontrak, ['disetujui', 'valid'], true);

        return $this->renderHtml('documents.pdf.kontrak', [
            'company' => config('company'),
            'assets' => $this->companyAssets(),
            'kontrak' => $kontrak,
            'transaksi' => $kontrak->transaksi,
            'paymentSchedule' => $paymentSchedule,
            'showDirectorSignature' => $showDirectorSignature,
        ], 'a4', 'portrait');
    }

    public function renderInvoice(Invoice $invoice, ?string $stage = null): string
    {
        $invoice->loadMissing([
            'kontrak.transaksi.klien',
            'kontrak.transaksi.details' => fn ($query) => $query->orderBy('id_detail_pengadaan'),
        ]);

        $transaksi = $invoice->kontrak->transaksi;
        $normalizedStage = $stage !== null ? strtolower(trim($stage)) : null;

        $paymentSchedule = null;

        try {
            $paymentSchedule = PaymentSchedule::forTransaction($transaksi);
        } catch (DomainException) {
            $paymentSchedule = null;
        }

        $isDpScheme = $transaksi->skema_pembayaran === 'dp_lunas' && $paymentSchedule !== null;

        if ($normalizedStage === null || $normalizedStage === '') {
            $normalizedStage = self::STAGE_FULL;
        }

        if (! in_array($normalizedStage, [self::STAGE_FULL, self::STAGE_DP, self::STAGE_PELUNASAN], true)) {
            throw ValidationException::withMessages([
                'tahap' => 'Tahap invoice tidak valid.',
            ]);
        }

        if (in_array($normalizedStage, [self::STAGE_DP, self::STAGE_PELUNASAN], true) && ! $isDpScheme) {
            throw ValidationException::withMessages([
                'tahap' => 'Invoice tahap DP atau Pelunasan hanya tersedia untuk transaksi dengan skema pembayaran DP + Pelunasan.',
            ]);
        }

        $stageLabel = match ($normalizedStage) {
            self::STAGE_DP => 'Uang Muka (DP '.$transaksi->persentase_dp.'%)',
            self::STAGE_PELUNASAN => 'Pelunasan ('.number_format(100 - (float) $transaksi->persentase_dp, 2, ',', '.').'%)',
            default => null,
        };

        $dueDate = match ($normalizedStage) {
            self::STAGE_DP => $transaksi->tanggal_jatuh_tempo_dp,
            default => $transaksi->tanggal_jatuh_tempo_pelunasan,
        };

        $billedAmountCents = match ($normalizedStage) {
            self::STAGE_DP => (int) $paymentSchedule['dpCents'],
            self::STAGE_PELUNASAN => (int) $paymentSchedule['sisaCents'],
            default => Money::toCents($invoice->total_tagihan),
        };

        return $this->renderHtml('documents.pdf.invoice', [
            'company' => config('company'),
            'assets' => $this->companyAssets(),
            'invoice' => $invoice,
            'transaksi' => $transaksi,
            'stage' => $normalizedStage,
            'stageLabel' => $stageLabel,
            'dueDate' => $dueDate,
            'billedAmount' => Money::toDecimal($billedAmountCents),
            'fullTotal' => Money::toDecimal(Money::toCents($invoice->total_tagihan)),
        ], 'a4', 'portrait');
    }

    public function renderKuitansi(Kuitansi $kuitansi): string
    {
        $kuitansi->loadMissing([
            'pembayaran.invoice.kontrak.transaksi.klien',
            'pembayaran.invoice.pembayaran',
        ]);

        $pembayaran = $kuitansi->pembayaran;
        $invoice = $pembayaran->invoice;
        $transaksi = $invoice->kontrak->transaksi;

        $paymentTypeLabel = $this->resolveKuitansiPaymentType($kuitansi);

        // A5 landscape (210mm x 148mm) provides balanced receipt proportions without forcing A4
        return $this->renderHtml('documents.pdf.kuitansi', [
            'company' => config('company'),
            'assets' => $this->companyAssets(),
            'kuitansi' => $kuitansi,
            'pembayaran' => $pembayaran,
            'invoice' => $invoice,
            'transaksi' => $transaksi,
            'paymentTypeLabel' => $paymentTypeLabel,
        ], 'a5', 'landscape');
    }

    /**
     * @param  array<string, mixed>  $terms
     */
    public function renderPks(Pks $pks, array $terms, bool $showDirectorSignature = false): string
    {
        $pks->loadMissing([
            'transaksi.klien',
            'transaksi.kontrak',
            'tenagaKerja',
            'approver',
        ]);

        return $this->renderHtml('documents.pdf.pks', [
            'company' => config('company'),
            'assets' => $this->companyAssets(),
            'pks' => $pks,
            'transaksi' => $pks->transaksi,
            'worker' => $pks->tenagaKerja,
            'terms' => $terms,
            'showDirectorSignature' => $showDirectorSignature,
        ], 'a4', 'portrait');
    }

    public function safeFilename(string $prefix, string $documentNumber, ?string $suffix = null): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_-]+/', '-', $documentNumber) ?? $documentNumber;
        $sanitized = trim($sanitized, '-');

        $parts = array_filter([$prefix, $sanitized, $suffix]);

        return implode('-', $parts).'.pdf';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderHtml(string $view, array $data, string|array $paper, string $orientation): string
    {
        $pdf = Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->setOptions([
                'defaultFont' => 'Times New Roman',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);

        return $pdf->output();
    }

    /**
     * @return array{logo:?string, stamp:?string, director_signature:?string}
     */
    private function companyAssets(): array
    {
        $disk = (string) config('company.assets.disk', 'local');

        return [
            'logo' => $this->toDataUri($disk, (string) config('company.assets.logo')),
            'stamp' => $this->toDataUri($disk, (string) config('company.assets.stamp')),
            'director_signature' => $this->toDataUri($disk, (string) config('company.assets.director_signature')),
        ];
    }

    private function toDataUri(string $disk, string $path): ?string
    {
        if ($path === '' || ! Storage::disk($disk)->exists($path)) {
            return null;
        }

        $binary = Storage::disk($disk)->get($path);

        if (! is_string($binary) || $binary === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    private function resolveKuitansiPaymentType(Kuitansi $kuitansi): string
    {
        $pembayaran = $kuitansi->pembayaran;
        $invoice = $pembayaran->invoice;
        $transaksi = $invoice->kontrak->transaksi;

        if ($transaksi->skema_pembayaran !== 'dp_lunas') {
            return 'Pelunasan';
        }

        $orderedPayments = $invoice->pembayaran
            ->sortBy('id_pembayaran')
            ->values();

        $totalTagihanCents = Money::toCents($invoice->total_tagihan);
        $cumulativeCents = 0;

        foreach ($orderedPayments as $idx => $item) {
            $cumulativeCents += Money::toCents($item->jumlah_pembayaran);

            if ((int) $item->id_pembayaran === (int) $pembayaran->id_pembayaran) {
                if ($cumulativeCents >= $totalTagihanCents) {
                    return 'Pelunasan';
                }

                return $idx === 0 ? 'Uang Muka (DP)' : 'Pembayaran Tahap '.($idx + 1);
            }
        }

        return 'Pembayaran';
    }
}
