<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Kuitansi;
use App\Services\Documents\PdfDocumentService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class KuitansiController extends Controller
{
    public function index(): View
    {
        $kuitansi = Kuitansi::query()
            ->with(['pembayaran.invoice.kontrak.transaksi.klien'])
            ->orderByDesc('id_kuitansi')
            ->paginate(10);

        return view('keuangan.kuitansi.index', [
            'kuitansi' => $kuitansi,
        ]);
    }

    public function show(Kuitansi $kuitansi): View
    {
        $kuitansi->load(['pembayaran.invoice.kontrak.transaksi.klien']);

        return view('keuangan.kuitansi.show', [
            'kuitansi' => $kuitansi,
        ]);
    }

    public function pdf(Kuitansi $kuitansi, PdfDocumentService $pdfs): Response
    {
        $binary = $pdfs->renderKuitansi($kuitansi);
        $filename = $pdfs->safeFilename('Kuitansi', $kuitansi->nomor_kuitansi);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}