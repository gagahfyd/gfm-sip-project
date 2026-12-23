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
use Illuminate\Auth\Access\AuthorizationException;

class DirectorDashboardService
{
    private const LIST_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        if (! $user->hasRole(UserRole::DIREKTUR)) {
            throw new AuthorizationException('Hanya Direktur yang dapat mengakses ringkasan dashboard direktur.');
        }

        $transaksiCounts = TransaksiPengadaan::query()
            ->selectRaw('jenis_pengadaan, COUNT(*) as aggregate')
            ->groupBy('jenis_pengadaan')
            ->pluck('aggregate', 'jenis_pengadaan');

        // Direktur tidak boleh melihat kontrak berstatus draft.
        $kontrakCounts = Kontrak::query()
            ->where('status_kontrak', '!=', 'draft')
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

        return [
            'kpis' => [
                'transaksi_total' => $transaksiBarang + $transaksiJasa,
                'transaksi_barang' => $transaksiBarang,
                'transaksi_jasa' => $transaksiJasa,
                'kontrak_menunggu_persetujuan' => (int) ($kontrakCounts['diajukan'] ?? 0),
                'kontrak_disetujui' => (int) ($kontrakCounts['disetujui'] ?? 0),
                'kontrak_valid' => (int) ($kontrakCounts['valid'] ?? 0),
                'kontrak_ditolak' => (int) ($kontrakCounts['ditolak'] ?? 0),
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
                'pks_ditandatangani' => Pks::query()
                    ->where('status_pks', Pks::STATUS_DITANDATANGANI)
                    ->count(),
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
            'lists' => [
                'pending_contract_approvals' => Kontrak::query()
                    ->select([
                        'id_kontrak',
                        'id_transaksi',
                        'nomor_kontrak',
                        'tanggal_pengajuan',
                        'status_kontrak',
                    ])
                    ->with([
                        'transaksi:id_transaksi,id_klien,nomor_transaksi,nama_proyek,jenis_pengadaan,total_harga_jual',
                        'transaksi.klien:id_klien,nama_perusahaan',
                    ])
                    ->where('status_kontrak', 'diajukan')
                    ->orderBy('tanggal_pengajuan')
                    ->orderBy('id_kontrak')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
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
                        'kontrak' => fn ($query) => $query
                            ->select(['id_kontrak', 'id_transaksi', 'nomor_kontrak', 'status_kontrak'])
                            ->where('status_kontrak', '!=', 'draft'),
                    ])
                    ->orderByDesc('id_transaksi')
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
                'active_placements' => PenempatanSdm::query()
                    ->select([
                        'id_penempatan',
                        'id_pks',
                        'posisi_pekerjaan',
                        'lokasi_proyek',
                        'tanggal_mulai',
                        'tanggal_selesai',
                        'status_penempatan',
                    ])
                    ->with([
                        'pks:id_pks,id_transaksi,id_tenaga_kerja,nomor_pks,status_pks',
                        'pks.tenagaKerja:id_tenaga_kerja,nama,keahlian,status',
                        'pks.transaksi:id_transaksi,nomor_transaksi,nama_proyek',
                    ])
                    ->where('status_penempatan', PenempatanSdm::STATUS_BERLANGSUNG)
                    ->orderByDesc('id_penempatan')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
            ],
        ];
    }
}
