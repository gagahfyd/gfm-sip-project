<?php

namespace App\Http\Controllers\Keuangan;

use App\Exceptions\Finance\DocumentNumberRetryExhaustedException;
use App\Exceptions\Finance\FinanceConcurrencyException;
use App\Exceptions\Finance\InvoiceAlreadyExistsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\IssueInvoiceRequest;
use App\Models\Kontrak;
use App\Services\Finance\InvoiceIssuanceService;
use Illuminate\Http\RedirectResponse;

class InvoiceIssuanceController extends Controller
{
    public function store(
        IssueInvoiceRequest $request,
        Kontrak $kontrak,
        InvoiceIssuanceService $service
    ): RedirectResponse {
        try {
            $invoice = $service->issue($kontrak);
        } catch (InvoiceAlreadyExistsException $exception) {
            return redirect()
                ->route('keuangan.invoice.show', $exception->invoice)
                ->with('error', 'Kontrak ini sudah memiliki invoice.');
        } catch (DocumentNumberRetryExhaustedException|FinanceConcurrencyException $exception) {
            return redirect()
                ->route('administrasi.kontrak.show', $kontrak)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('keuangan.invoice.show', $invoice)
            ->with('success', "Invoice {$invoice->nomor_invoice} berhasil diterbitkan.");
    }
}