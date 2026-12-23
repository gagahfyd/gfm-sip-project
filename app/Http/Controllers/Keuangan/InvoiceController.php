<?php

namespace App\Http\Controllers\Keuangan;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Documents\PdfDocumentService;
use App\Support\PaymentSchedule;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::query()
            ->with(['kontrak.transaksi.klien'])
            ->orderByDesc('id_invoice')
            ->paginate(10);

        return view('keuangan.invoice.index', [
            'invoices' => $invoices,
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load([
            'kontrak.transaksi.klien',
            'pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran'),
            'pembayaran.kuitansi',
        ]);

        $paymentSchedule = null;
        $paymentScheduleError = null;
        $transaksi = $invoice->kontrak?->transaksi;

        if ($transaksi !== null) {
            try {
                $paymentSchedule = PaymentSchedule::forTransaction($transaksi);
            } catch (DomainException $exception) {
                $paymentScheduleError = $exception->getMessage();
            }
        }

        $user = $request->user();
        $isAdmin = $user->hasRole(UserRole::ADMIN);
        $isDirector = $user->hasRole(UserRole::DIREKTUR);
        $kontrak = $invoice->kontrak;

        $kontrakUrl = match (true) {
            $kontrak === null => null,
            $isAdmin => route('administrasi.kontrak.show', $kontrak),
            $isDirector && $kontrak->status_kontrak !== 'draft' => route('direktur.kontrak.show', $kontrak),
            default => null,
        };

        $transaksiUrl = match (true) {
            $transaksi === null => null,
            $isAdmin => route('administrasi.transaksi-pengadaan.show', $transaksi),
            $isDirector => route('direktur.transaksi-pengadaan.show', $transaksi),
            default => null,
        };

        $canRecordPayment = $isAdmin
            && $invoice->status_invoice !== 'lunas';

        return view('keuangan.invoice.show', [
            'invoice' => $invoice,
            'paymentSchedule' => $paymentSchedule,
            'paymentScheduleError' => $paymentScheduleError,
            'kontrakUrl' => $kontrakUrl,
            'transaksiUrl' => $transaksiUrl,
            'canRecordPayment' => $canRecordPayment,
            'canManageProof' => $isAdmin,
        ]);
    }

    public function pdf(Request $request, Invoice $invoice, PdfDocumentService $pdfs): Response
    {
        $stage = $request->query('tahap');
        $stageStr = is_string($stage) ? trim($stage) : null;

        $binary = $pdfs->renderInvoice($invoice, $stageStr);
        $suffix = in_array($stageStr, [PdfDocumentService::STAGE_DP, PdfDocumentService::STAGE_PELUNASAN], true)
            ? strtoupper($stageStr)
            : null;
        $filename = $pdfs->safeFilename('Invoice', $invoice->nomor_invoice, $suffix);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}