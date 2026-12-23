<?php

namespace App\Http\Controllers\Direktur;

use App\Http\Controllers\Controller;
use App\Http\Requests\Direktur\SetujuiKontrakRequest;
use App\Http\Requests\Direktur\TolakKontrakRequest;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Services\Documents\PdfDocumentService;
use App\Services\Procurement\TransactionLifecycleService;
use App\Support\PaymentSchedule;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KontrakController extends Controller
{
    private const STATUSES = ['diajukan', 'ditolak', 'disetujui', 'valid', 'dibatalkan'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if (! in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $kontrak = Kontrak::query()
            ->with(['transaksi.klien', 'pengguna'])
            ->whereIn('status_kontrak', self::STATUSES)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nomor_kontrak', 'like', "%{$search}%")
                        ->orWhereHas('transaksi', function ($query) use ($search) {
                            $query->where('nomor_transaksi', 'like', "%{$search}%")
                                ->orWhere('nama_proyek', 'like', "%{$search}%")
                                ->orWhereHas('klien', function ($query) use ($search) {
                                    $query->where('nama_perusahaan', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status_kontrak', $status))
            ->orderByRaw("CASE WHEN status_kontrak = 'diajukan' THEN 0 ELSE 1 END")
            ->orderByDesc('id_kontrak')
            ->paginate(10)
            ->withQueryString();

        return view('direktur.kontrak.index', [
            'kontrak' => $kontrak,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(Kontrak $kontrak): View
    {
        $this->ensureSubmitted($kontrak);
        $this->loadKontrak($kontrak);

        $paymentSchedule = null;
        $paymentScheduleError = null;

        try {
            $paymentSchedule = PaymentSchedule::forTransaction($kontrak->transaksi);
        } catch (DomainException $exception) {
            $paymentScheduleError = $exception->getMessage();
        }

        return view('direktur.kontrak.show', [
            'kontrak' => $kontrak,
            'paymentSchedule' => $paymentSchedule,
            'paymentScheduleError' => $paymentScheduleError,
            'paymentScheduleResolved' => true,
        ]);
    }

    public function setujui(SetujuiKontrakRequest $request, Kontrak $kontrak): RedirectResponse
    {
        $kontrak = $this->approve($kontrak, (int) $request->user()->id_pengguna);

        app(TransactionLifecycleService::class)->syncById((int) $kontrak->id_transaksi);

        return redirect()
            ->route('direktur.kontrak.show', $kontrak)
            ->with('success', "Kontrak disetujui dengan nomor {$kontrak->nomor_kontrak}.");
    }

    public function tolak(TolakKontrakRequest $request, Kontrak $kontrak): RedirectResponse
    {
        DB::transaction(function () use ($request, $kontrak) {
            $transaksi = $this->lockTransaksi($kontrak->id_transaksi);
            $kontrak = $this->lockKontrak($transaksi, $kontrak->id_kontrak);

            if ($kontrak->status_kontrak !== 'diajukan') {
                abort(423, 'Kontrak hanya dapat ditolak dari status Diajukan.');
            }

            $kontrak->update([
                'id_pengguna' => null,
                'tanggal_persetujuan' => null,
                'tanggal_validasi' => null,
                'status_kontrak' => 'ditolak',
                'catatan_penolakan' => $request->validated('catatan_penolakan'),
            ]);
        });

        app(TransactionLifecycleService::class)->syncById((int) $kontrak->id_transaksi);

        return redirect()
            ->route('direktur.kontrak.show', $kontrak)
            ->with('success', 'Kontrak ditolak. Alasan penolakan telah dicatat.');
    }

    public function dokumen(Kontrak $kontrak): StreamedResponse
    {
        $this->ensureSubmitted($kontrak);

        if (! is_string($kontrak->file_kontrak) || ! Storage::disk('local')->exists($kontrak->file_kontrak)) {
            abort(404, 'Dokumen kontrak tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $kontrak->file_kontrak,
            basename($kontrak->file_kontrak)
        );
    }

    public function pdf(Kontrak $kontrak, PdfDocumentService $pdfs): Response
    {
        $this->ensureSubmitted($kontrak);

        $binary = $pdfs->renderContract($kontrak);
        $filename = $pdfs->safeFilename('Kontrak', $kontrak->nomor_kontrak ?: 'kontrak-'.$kontrak->id_kontrak);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function approve(Kontrak $kontrak, int $idPengguna): Kontrak
    {
        return DB::transaction(function () use ($kontrak, $idPengguna) {
            $transaksi = $this->lockTransaksi($kontrak->id_transaksi);
            $kontrak = $this->lockKontrak($transaksi, $kontrak->id_kontrak);

            if ($kontrak->status_kontrak !== 'diajukan') {
                abort(423, 'Kontrak hanya dapat disetujui dari status Diajukan.');
            }

            $kontrak->update([
                'id_pengguna' => $idPengguna,
                'tanggal_persetujuan' => now()->toDateString(),
                'status_kontrak' => 'disetujui',
            ]);

            return $kontrak;
        });
    }

    private function ensureSubmitted(Kontrak $kontrak): void
    {
        abort_if($kontrak->status_kontrak === 'draft', 404);
    }

    private function loadKontrak(Kontrak $kontrak): void
    {
        $kontrak->load([
            'transaksi.klien',
            'transaksi.details' => fn ($query) => $query->orderBy('id_detail_pengadaan'),
            'transaksi.details.penawaranVendor' => fn ($query) => $query
                ->where('status_pemilihan', 'dipilih')
                ->with('vendor'),
            'pengguna',
            'invoice',
        ]);
    }

    private function lockTransaksi(int $id): TransaksiPengadaan
    {
        return TransaksiPengadaan::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockKontrak(TransaksiPengadaan $transaksi, int $id): Kontrak
    {
        return Kontrak::query()
            ->whereKey($id)
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->lockForUpdate()
            ->firstOrFail();
    }
}