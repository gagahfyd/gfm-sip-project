<?php

namespace App\Services\Dashboard;

use App\Enums\UserRole;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class FieldDashboardService
{
    private const LIST_LIMIT = 5;

    private const OPERATIONAL_PO_COLUMNS = [
        'id_po',
        'id_transaksi',
        'id_vendor',
        'nomor_po',
        'tanggal_po',
        'status_po',
    ];

    private const OPERATIONAL_TRANSAKSI_COLUMNS = [
        'id_transaksi',
        'nomor_transaksi',
        'nama_proyek',
    ];

    private const OPERATIONAL_DETAIL_PO_COLUMNS = [
        'id_detail_po',
        'id_po',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
    ];

    /**
     * Proyeksi operasional murni untuk Staf Penerima Lapangan tanpa kolom atau modul finansial.
     *
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        if (! $user->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            throw new AuthorizationException('Hanya Staf Penerima Lapangan yang dapat mengakses ringkasan dashboard lapangan.');
        }

        $receiptCounts = PenerimaanBarang::query()
            ->selectRaw('status_penerimaan, COUNT(*) as aggregate')
            ->groupBy('status_penerimaan')
            ->pluck('aggregate', 'status_penerimaan');

        $discrepancyCounts = Ketidaksesuaian::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $sesuai = (int) ($receiptCounts[PenerimaanBarang::STATUS_SESUAI] ?? 0);
        $tidakSesuai = (int) ($receiptCounts[PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN] ?? 0);

        return [
            'kpis' => [
                'po_perlu_diterima' => PurchaseOrder::query()
                    ->where('status_po', PurchaseOrder::STATUS_DITERBITKAN)
                    ->whereDoesntHave('penerimaanBarang')
                    ->count(),
                'po_sudah_diterima' => PurchaseOrder::query()
                    ->where('status_po', PurchaseOrder::STATUS_DITERIMA)
                    ->count(),
                'penerimaan_total' => $sesuai + $tidakSesuai,
                'penerimaan_sesuai' => $sesuai,
                'penerimaan_ketidaksesuaian' => $tidakSesuai,
                'ketidaksesuaian_terbuka' => (int) ($discrepancyCounts[Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI] ?? 0)
                    + (int) ($discrepancyCounts[Ketidaksesuaian::STATUS_DALAM_PROSES] ?? 0),
                'ketidaksesuaian_selesai' => (int) ($discrepancyCounts[Ketidaksesuaian::STATUS_SELESAI] ?? 0),
            ],
            'lists' => [
                'pending_purchase_orders' => PurchaseOrder::query()
                    ->select(self::OPERATIONAL_PO_COLUMNS)
                    ->with([
                        'vendor:id_vendor,nama_vendor',
                        'transaksi' => fn ($query) => $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
                        'details' => fn ($query) => $query->select(self::OPERATIONAL_DETAIL_PO_COLUMNS),
                    ])
                    ->where('status_po', PurchaseOrder::STATUS_DITERBITKAN)
                    ->whereDoesntHave('penerimaanBarang')
                    ->orderByDesc('id_po')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'recent_receipts' => PenerimaanBarang::query()
                    ->select([
                        'id_penerimaan',
                        'id_po',
                        'id_pengguna',
                        'nomor_surat_jalan',
                        'tanggal_terima',
                        'status_penerimaan',
                    ])
                    ->with([
                        'pengguna:id_pengguna,nama',
                        'purchaseOrder' => fn ($query) => $query->select(self::OPERATIONAL_PO_COLUMNS),
                        'purchaseOrder.vendor:id_vendor,nama_vendor',
                        'purchaseOrder.transaksi' => fn ($query) => $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
                    ])
                    ->orderByDesc('id_penerimaan')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
                'recent_discrepancies' => Ketidaksesuaian::query()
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
                        'detailPenerimaan.detailPurchaseOrder' => fn ($query) => $query->select(self::OPERATIONAL_DETAIL_PO_COLUMNS),
                        'detailPenerimaan.penerimaanBarang:id_penerimaan,id_po,nomor_surat_jalan',
                        'detailPenerimaan.penerimaanBarang.purchaseOrder' => fn ($query) => $query->select(self::OPERATIONAL_PO_COLUMNS),
                        'tindakLanjut:id_tindak_lanjut,id_ketidaksesuaian,jenis_tindak_lanjut,status',
                    ])
                    ->orderByDesc('id_ketidaksesuaian')
                    ->limit(self::LIST_LIMIT)
                    ->get(),
            ],
        ];
    }
}
