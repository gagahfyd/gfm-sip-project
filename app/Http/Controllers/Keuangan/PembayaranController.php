<?php

namespace App\Http\Controllers\Keuangan;

use App\Enums\UserRole;
use App\Exceptions\Finance\DocumentNumberRetryExhaustedException;
use App\Exceptions\Finance\FinanceConcurrencyException;
use App\Exceptions\Finance\PaymentProofStorageException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StorePembayaranRequest;
use App\Http\Requests\Administrasi\UploadBuktiPembayaranRequest;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Services\Finance\PaymentProofStorage;
use App\Services\Finance\PaymentService;
use App\Services\Finance\PaymentTokenService;
use App\Support\Money;
use App\Support\PaymentSchedule;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    public function create(
        Request $request,
        Invoice $invoice,
        PaymentTokenService $tokens
    ): View|RedirectResponse {
        if ($invoice->status_invoice === 'lunas') {
            return redirect()
                ->route('keuangan.invoice.show', $invoice)
                ->with('error', 'Invoice ini sudah lunas.');
        }

        $remaining = Money::toCents($invoice->total_tagihan) - Money::toCents($invoice->total_terbayar);

        if ($remaining <= 0) {
            return redirect()
                ->route('keuangan.invoice.show', $invoice)
                ->with('error', 'Invoice ini tidak memiliki sisa tagihan.');
        }

        $invoice->load('kontrak.transaksi.klien');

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

        return view('keuangan.pembayaran.create', [
            'invoice' => $invoice,
            'token' => $tokens->issue($invoice, $request->user()),
            'remaining' => Money::toDecimal($remaining),
            'paymentSchedule' => $paymentSchedule,
            'paymentScheduleError' => $paymentScheduleError,
        ]);
    }

    public function store(
        StorePembayaranRequest $request,
        Invoice $invoice,
        PaymentService $service
    ): RedirectResponse {
        $validated = $request->validated();
        $token = (string) $validated['token_idempotensi'];
        $proof = $request->file('file_bukti_pembayaran');

        $data = [
            'tanggal_pembayaran' => $validated['tanggal_pembayaran'],
            'jumlah_pembayaran' => $validated['jumlah_pembayaran'],
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'keterangan' => $validated['keterangan'] ?? null,
        ];

        try {
            $payment = $service->record($invoice, $data, $request->user(), $token, $proof);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('keuangan.pembayaran.create', $invoice)
                ->withInput($request->except(['token_idempotensi', 'file_bukti_pembayaran']))
                ->withErrors($exception->errors());
        } catch (DocumentNumberRetryExhaustedException|FinanceConcurrencyException|PaymentProofStorageException $exception) {
            return redirect()
                ->route('keuangan.invoice.show', $invoice)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('keuangan.kuitansi.show', $payment->kuitansi)
            ->with('success', "Pembayaran dan kuitansi {$payment->kuitansi->nomor_kuitansi} berhasil dicatat.");
    }

    public function bukti(
        Request $request,
        Pembayaran $pembayaran,
        PaymentProofStorage $proofStorage
    ): StreamedResponse {
        $user = $request->user();

        abort_unless(
            $user !== null && ($user->hasRole(UserRole::ADMIN) || $user->hasRole(UserRole::DIREKTUR)),
            403
        );

        return $proofStorage->download($pembayaran);
    }

    public function unggahBukti(
        UploadBuktiPembayaranRequest $request,
        Pembayaran $pembayaran,
        PaymentService $service
    ): RedirectResponse {
        try {
            $service->replaceProof($pembayaran, $request->file('file_bukti_pembayaran'));
        } catch (PaymentProofStorageException $exception) {
            return redirect()
                ->route('keuangan.invoice.show', $pembayaran->id_invoice)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('keuangan.invoice.show', $pembayaran->id_invoice)
            ->with('success', 'Bukti pembayaran berhasil diperbarui.');
    }
}