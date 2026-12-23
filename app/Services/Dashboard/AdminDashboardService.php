<?php

namespace App\Services\Dashboard;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Kontrak;
use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

class AdminDashboardService
{
    private const LIST_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        if (! $user->hasRole(UserRole::ADMIN)) {
            throw new AuthorizationException('Hanya Staf Administrasi yang dapat mengakses ringkasan dashboard administrasi.');
        }

        $transaksiCounts = TransaksiPengadaan::query()
            ->selectRaw('jenis_pengadaan, COUNT(*) as aggregate')
            ->groupBy('jenis_pengadaan')
            ->pluck('aggregate', 'jenis_pengadaan');

        $kontrakCounts = Kontrak::query()
            ->selectRaw('status_kontrak, COUNT(*) as aggregate')
            ->groupBy('status_kontrak')
            ->pluck('aggregate', 'status_kontrak');

        $invoiceCounts = Invoice::query()
            ->selectRaw('status_invoice, COUNT(*) as aggregate')
            ->groupBy('status_invoice')
            ->pluck('aggregate', 'status_invoice');

        $poCounts = PurchaseOrder::query()
            ->selectRaw('status_po, COUNT(*) as aggregate')
            ->groupBy('status_po')
            ->pluck('aggregate', 'status_po');

        $pksCounts = Pks::query()
            ->selectRaw('status_pks, COUNT(*) as aggregate')
            ->groupBy('status_pks')
            ->pluck('aggregate', 'status_pks');

        $nilaiKontrakValid = (string) (TransaksiPengadaan::query()
            ->whereHas('kontrak', fn ($query) => $query->where('status_kontrak', 'valid'))
            ->sum('total_harga_jual') ?? '0');

        $invoiceTotals = Invoice::query()
            ->selectRaw('COALESCE(SUM(total_tagihan), 0) as total_tagihan, COALESCE(SUM(total_terbayar), 0) as total_terbayar')
            ->first();

        $totalTagihan = number_format((float) ($invoiceTotals->total_tagihan ?? 0), 2, '.', '');
        $totalTerbayar = number_format((float) ($invoiceTotals->total_terbayar ?? 0), 2, '.', '');
        $sisaPiutang = number_format(max(0.0, (float) $totalTagihan - (float) $totalTerbayar), 2, '.', '');

        $transaksiBarang = (int) ($transaksiCounts['barang'] ?? 0);
        $transaksiJasa = (int) ($transaksiCounts['jasa'] ?? 0);

        $now = CarbonImmutable::now('Asia/Jakarta');
        $startMonth = $now->startOfMonth()->subMonths(11);
        $endMonth = $now->endOfMonth();

        $monthlyCounts = TransaksiPengadaan::query()
            ->select(['tanggal_transaksi', 'jenis_pengadaan'])
            ->whereDate('tanggal_transaksi', '>=', $startMonth->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $endMonth->toDateString())
            ->get()
            ->groupBy(static fn (TransaksiPengadaan $tx): string => $tx->tanggal_transaksi->format('Y-m'))
            ->map(static fn ($rows): array => [
                'barang' => $rows->where('jenis_pengadaan', 'barang')->count(),
                'jasa' => $rows->where('jenis_pengadaan', 'jasa')->count(),
            ]);

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthlyTransactions = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $startMonth->addMonths($i);
            $key = $month->format('Y-m');
            $counts = $monthlyCounts->get($key, ['barang' => 0, 'jasa' => 0]);

            $monthlyTransactions[] = [
                'key' => $key,
                'label' => $monthNames[$month->month],
                'full_label' => $monthNames[$month->month].' '.$month->year,
                'barang' => (int) $counts['barang'],
                'jasa' => (int) $counts['jasa'],
            ];
        }

        return [
            'kpis' => [
                'transaksi_total' => $transaksiBarang + $transaksiJasa,
                'transaksi_barang' => $transaksiBarang,
                'transaksi_jasa' => $transaksiJasa,
                'kontrak_draft' => (int) ($kontrakCounts['draft'] ?? 0),
                'kontrak_diajukan' => (int) ($kontrakCounts['diajukan'] ?? 0),
                'kontrak_ditolak' => (int) ($kontrakCounts['ditolak'] ?? 0),
                'kontrak_disetujui' => (int) ($kontrakCounts['disetujui'] ?? 0),
                'kontrak_valid' => (int) ($kontrakCounts['valid'] ?? 0),
                'kontrak_dibatalkan' => (int) ($kontrakCounts['dibatalkan'] ?? 0),
                'invoice_belum_lunas' => (int) ($invoiceCounts['belum_dibayar'] ?? 0) + (int) ($invoiceCounts['dibayar_sebagian'] ?? 0),
                'invoice_lunas' => (int) ($invoiceCounts['lunas'] ?? 0),
                'po_diterbitkan' => (int) ($poCounts[PurchaseOrder::STATUS_DITERBITKAN] ?? 0),
                'po_diterima' => (int) ($poCounts[PurchaseOrder::STATUS_DITERIMA] ?? 0),
                'penerimaan_total' => PenerimaanBarang::query()->count(),
                'ketidaksesuaian_terbuka' => Ketidaksesuaian::query()
                    ->whereIn('status', [
                        Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI,
                        Ketidaksesuaian::STATUS_DALAM_PROSES,
                    ])
                    ->count(),
                'pks_menunggu_tanda_tangan' => (int) ($pksCounts[Pks::STATUS_MENUNGGU_TANDA_TANGAN] ?? 0),
                'pks_ditandatangani' => (int) ($pksCounts[Pks::STATUS_DITANDATANGANI] ?? 0),
                'penempatan_berlangsung' => PenempatanSdm::query()
                    ->where('status_penempatan', PenempatanSdm::STATUS_BERLANGSUNG)
                    ->count(),
            ],
            'financials' => [
                'nilai_kontrak_valid' => number_format((float) $nilaiKontrakValid, 2, '.', ''),
                'total_tagihan_invoice' => $totalTagihan,
                'total_terbayar_invoice' => $totalTerbayar,
                'sisa_piutang_invoice' => $sisaPiutang,
            ],
            'charts' => [
                'transaksi_bulanan' => $monthlyTransactions,
            ],
            'lists' => [
                'recent_transactions' => TransaksiPengadaan::query()
                    ->select([
                        'id_transaksi',
                        'id_klien',
                        'nomor_transaksi',
                        'tanggal_transaksi',
                        'nama_proyek',
                        'jenis_pengadaan',
                        'total_harga_jual',
                    ])
                    ->with([
                        'klien:id_klien,nama_perusahaan',
                        'kontrak:id_kontrak,id_transaksi,nomor_kontrak,status_kontrak',
                    ])
                    ->orderByDesc('id_transaksi')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'actionable_contracts' => Kontrak::query()
                    ->select([
                        'id_kontrak',
                        'id_transaksi',
                        'nomor_kontrak',
                        'status_kontrak',
                        'tanggal_pengajuan',
                        'tanggal_persetujuan',
                    ])
                    ->with([
                        'transaksi:id_transaksi,id_klien,nomor_transaksi,nama_proyek',
                        'transaksi.klien:id_klien,nama_perusahaan',
                    ])
                    ->whereIn('status_kontrak', ['ditolak', 'disetujui'])
                    ->orderByDesc('id_kontrak')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'unpaid_invoices' => Invoice::query()
                    ->select([
                        'id_invoice',
                        'id_kontrak',
                        'nomor_invoice',
                        'tanggal_terbit',
                        'total_tagihan',
                        'total_terbayar',
                        'status_invoice',
                    ])
                    ->with([
                        'kontrak:id_kontrak,id_transaksi,nomor_kontrak',
                        'kontrak.transaksi:id_transaksi,id_klien,nomor_transaksi,nama_proyek,tanggal_jatuh_tempo_pelunasan',
                        'kontrak.transaksi.klien:id_klien,nama_perusahaan',
                    ])
                    ->whereIn('status_invoice', ['belum_dibayar', 'dibayar_sebagian'])
                    ->orderByDesc('id_invoice')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'open_discrepancies' => Ketidaksesuaian::query()
                    ->select([
                        'id_ketidaksesuaian',
                        'id_detail_penerimaan',
                        'jenis_ketidaksesuaian',
                        'jumlah_bermasalah',
                        'tanggal_catat',
                        'status',
                    ])
                    ->with([
                        'detailPenerimaan:id_detail_penerimaan,id_penerimaan,id_detail_po',
                        'detailPenerimaan.detailPurchaseOrder:id_detail_po,nama_barang,satuan',
                        'detailPenerimaan.penerimaanBarang:id_penerimaan,id_po,nomor_surat_jalan',
                        'detailPenerimaan.penerimaanBarang.purchaseOrder:id_po,nomor_po',
                    ])
                    ->whereIn('status', [
                        Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI,
                        Ketidaksesuaian::STATUS_DALAM_PROSES,
                    ])
                    ->orderByDesc('id_ketidaksesuaian')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'workforce_attention' => Pks::query()
                    ->select([
                        'id_pks',
                        'id_transaksi',
                        'id_tenaga_kerja',
                        'nomor_pks',
                        'tanggal_pembuatan',
                        'status_pks',
                    ])
                    ->with([
                        'transaksi:id_transaksi,nomor_transaksi,nama_proyek',
                        'tenagaKerja:id_tenaga_kerja,nama,keahlian,status',
                    ])
                    ->whereIn('status_pks', [
                        Pks::STATUS_DRAFT,
                        Pks::STATUS_MENUNGGU_TANDA_TANGAN,
                    ])
                    ->orderByDesc('id_pks')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
            ],
        ];
    }
}
