<?php

namespace App\Services\Receiving;

use App\Models\DetailPenerimaan;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class GoodsReceivingReadService
{
    private const PO_COLUMNS = [
        'id_po',
        'id_transaksi',
        'id_vendor',
        'id_pengguna',
        'nomor_po',
        'tanggal_po',
        'status_po',
    ];

    private const VENDOR_COLUMNS = [
        'id_vendor',
        'nama_vendor',
        'alamat',
        'nama_kontak',
        'nomor_telepon',
        'email',
    ];

    private const OPERATIONAL_TRANSAKSI_COLUMNS = [
        'id_transaksi',
        'id_klien',
        'nomor_transaksi',
        'tanggal_transaksi',
        'nama_proyek',
        'jenis_pengadaan',
        'status_transaksi',
    ];

    private const OPERATIONAL_DETAIL_PO_COLUMNS = [
        'id_detail_po',
        'id_po',
        'id_detail_pengadaan',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
    ];

    private const FINANCIAL_DETAIL_PO_COLUMNS = [
        'id_detail_po',
        'id_po',
        'id_detail_pengadaan',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
        'harga_beli',
    ];

    public function canViewFinancials(User $user, ?PenerimaanBarang $penerimaan = null): bool
    {
        return $penerimaan !== null
            ? Gate::forUser($user)->allows('viewFinancials', $penerimaan)
            : Gate::forUser($user)->allows('viewFinancials', PenerimaanBarang::class);
    }

    public function queryFor(User $user, ?string $search = null, ?string $status = null): Builder
    {
        Gate::forUser($user)->authorize('viewAny', PenerimaanBarang::class);

        $includeFinancials = $this->canViewFinancials($user);
        $searchTerm = trim((string) $search);
        $statusFilter = trim((string) $status);

        if (! in_array($statusFilter, [PenerimaanBarang::STATUS_SESUAI, PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN], true)) {
            $statusFilter = '';
        }

        return PenerimaanBarang::query()
            ->with($this->eagerLoadReceiving($includeFinancials))
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $query) use ($searchTerm): void {
                    $query->where('nomor_surat_jalan', 'like', "%{$searchTerm}%")
                        ->orWhereHas('purchaseOrder', function (Builder $q) use ($searchTerm): void {
                            $q->where('nomor_po', 'like', "%{$searchTerm}%")
                                ->orWhereHas('vendor', fn (Builder $vq) => $vq->where('nama_vendor', 'like', "%{$searchTerm}%"))
                                ->orWhereHas('transaksi', fn (Builder $tq) => $tq->where('nama_proyek', 'like', "%{$searchTerm}%"));
                        });
                });
            })
            ->when($statusFilter !== '', fn (Builder $query) => $query->where('status_penerimaan', $statusFilter))
            ->orderByDesc('id_penerimaan');
    }

    public function paginateFor(
        User $user,
        int $perPage = 10,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator {
        return $this->queryFor($user, $search, $status)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadFor(PenerimaanBarang $penerimaan, User $user): PenerimaanBarang
    {
        Gate::forUser($user)->authorize('view', $penerimaan);

        $includeFinancials = $this->canViewFinancials($user, $penerimaan);

        return PenerimaanBarang::query()
            ->with($this->eagerLoadReceiving($includeFinancials))
            ->whereKey($penerimaan->getKey())
            ->firstOrFail();
    }

    /**
     * PO berstatus diterbitkan yang belum memiliki penerimaan (proyeksi operasional tanpa kolom finansial).
     *
     * @return Collection<int, PurchaseOrder>
     */
    public function pendingPurchaseOrdersForField(User $user): Collection
    {
        Gate::forUser($user)->authorize('create', PenerimaanBarang::class);

        return PurchaseOrder::query()
            ->select(self::PO_COLUMNS)
            ->with([
                'vendor' => fn ($query) => $query->select(self::VENDOR_COLUMNS),
                'transaksi' => fn ($query) => $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
                'details' => fn ($query) => $query->select(self::OPERATIONAL_DETAIL_PO_COLUMNS),
            ])
            ->where('status_po', PurchaseOrder::STATUS_DITERBITKAN)
            ->whereDoesntHave('penerimaanBarang')
            ->orderByDesc('id_po')
            ->get();
    }

    public function paginateDiscrepanciesFor(
        User $user,
        int $perPage = 10,
        ?string $status = null,
        ?string $search = null
    ): LengthAwarePaginator {
        Gate::forUser($user)->authorize('viewAny', TindakLanjut::class);

        $includeFinancials = $this->canViewFinancials($user);
        $statusFilter = trim((string) $status);
        $searchTerm = trim((string) $search);

        if (! in_array($statusFilter, Ketidaksesuaian::STATUS_OPTIONS, true)) {
            $statusFilter = '';
        }

        return Ketidaksesuaian::query()
            ->with($this->eagerLoadDiscrepancy($includeFinancials))
            ->when($statusFilter !== '', fn (Builder $query) => $query->where('status', $statusFilter))
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $q) use ($searchTerm): void {
                    $q->where('deskripsi', 'like', "%{$searchTerm}%")
                        ->orWhereHas('detailPenerimaan.detailPurchaseOrder', function (Builder $dq) use ($searchTerm): void {
                            $dq->where('nama_barang', 'like', "%{$searchTerm}%");
                        })
                        ->orWhereHas('detailPenerimaan.penerimaanBarang', function (Builder $pq) use ($searchTerm): void {
                            $pq->where('nomor_surat_jalan', 'like', "%{$searchTerm}%")
                                ->orWhereHas('purchaseOrder', function (Builder $poq) use ($searchTerm): void {
                                    $poq->where('nomor_po', 'like', "%{$searchTerm}%")
                                        ->orWhereHas('vendor', fn (Builder $vq) => $vq->where('nama_vendor', 'like', "%{$searchTerm}%"))
                                        ->orWhereHas('transaksi', fn (Builder $tq) => $tq->where('nama_proyek', 'like', "%{$searchTerm}%"));
                                });
                        });
                });
            })
            ->orderByDesc('id_ketidaksesuaian')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadDiscrepancyFor(Ketidaksesuaian $ketidaksesuaian, User $user): Ketidaksesuaian
    {
        Gate::forUser($user)->authorize('viewAny', TindakLanjut::class);

        $includeFinancials = $this->canViewFinancials($user);

        return Ketidaksesuaian::query()
            ->with($this->eagerLoadDiscrepancy($includeFinancials))
            ->whereKey($ketidaksesuaian->getKey())
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function presentSummary(PenerimaanBarang $penerimaan, User $user): array
    {
        Gate::forUser($user)->authorize('view', $penerimaan);

        $po = $penerimaan->purchaseOrder;

        return [
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'id_po' => $penerimaan->id_po,
            'nomor_surat_jalan' => $penerimaan->nomor_surat_jalan,
            'tanggal_terima' => $penerimaan->tanggal_terima?->toDateString(),
            'status_penerimaan' => $penerimaan->status_penerimaan,
            'catatan_pemeriksaan' => $penerimaan->catatan_pemeriksaan,
            'petugas' => $penerimaan->pengguna !== null ? [
                'id_pengguna' => $penerimaan->pengguna->id_pengguna,
                'nama' => $penerimaan->pengguna->nama,
            ] : null,
            'purchase_order' => $po !== null ? [
                'id_po' => $po->id_po,
                'nomor_po' => $po->nomor_po,
                'tanggal_po' => $po->tanggal_po?->toDateString(),
                'status_po' => $po->status_po,
                'vendor' => $po->vendor !== null ? [
                    'id_vendor' => $po->vendor->id_vendor,
                    'nama_vendor' => $po->vendor->nama_vendor,
                ] : null,
                'transaksi' => $po->transaksi !== null ? [
                    'id_transaksi' => $po->transaksi->id_transaksi,
                    'nomor_transaksi' => $po->transaksi->nomor_transaksi,
                    'nama_proyek' => $po->transaksi->nama_proyek,
                ] : null,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentDetail(PenerimaanBarang $penerimaan, User $user): array
    {
        $projected = $this->loadFor($penerimaan, $user);
        $includeFinancials = $this->canViewFinancials($user, $projected);

        $payload = $this->presentSummary($projected, $user);
        $payload['details'] = $projected->details->map(
            function (DetailPenerimaan $detail) use ($includeFinancials): array {
                $detailPo = $detail->detailPurchaseOrder;

                $item = [
                    'id_detail_penerimaan' => $detail->id_detail_penerimaan,
                    'id_detail_po' => $detail->id_detail_po,
                    'nama_barang' => $detailPo?->nama_barang,
                    'spesifikasi' => $detailPo?->spesifikasi,
                    'jumlah_pesan' => $detailPo?->jumlah_pesan,
                    'satuan' => $detailPo?->satuan,
                    'jumlah_diterima' => $detail->jumlah_diterima,
                    'kondisi_barang' => $detail->kondisi_barang,
                    'hasil_pemeriksaan' => $detail->hasil_pemeriksaan,
                    'catatan' => $detail->catatan,
                    'ketidaksesuaian' => $detail->ketidaksesuaian->map(
                        fn (Ketidaksesuaian $disc): array => $this->mapDiscrepancy($disc)
                    )->values()->all(),
                ];

                if ($includeFinancials && $detailPo !== null) {
                    $item['harga_beli'] = $detailPo->harga_beli;
                    $item['subtotal_po'] = $detailPo->subtotal();
                }

                return $item;
            }
        )->values()->all();

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function presentDiscrepancy(Ketidaksesuaian $ketidaksesuaian, User $user): array
    {
        $projected = $this->loadDiscrepancyFor($ketidaksesuaian, $user);
        $detail = $projected->detailPenerimaan;
        $detailPo = $detail?->detailPurchaseOrder;
        $penerimaan = $detail?->penerimaanBarang;
        $po = $penerimaan?->purchaseOrder;

        $payload = $this->mapDiscrepancy($projected);
        $payload['barang'] = [
            'id_detail_penerimaan' => $detail?->id_detail_penerimaan,
            'id_detail_po' => $detailPo?->id_detail_po,
            'nama_barang' => $detailPo?->nama_barang,
            'spesifikasi' => $detailPo?->spesifikasi,
            'jumlah_pesan' => $detailPo?->jumlah_pesan,
            'jumlah_diterima' => $detail?->jumlah_diterima,
            'satuan' => $detailPo?->satuan,
        ];
        $payload['penerimaan'] = $penerimaan !== null ? [
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'nomor_surat_jalan' => $penerimaan->nomor_surat_jalan,
            'tanggal_terima' => $penerimaan->tanggal_terima?->toDateString(),
            'status_penerimaan' => $penerimaan->status_penerimaan,
        ] : null;
        $payload['purchase_order'] = $po !== null ? [
            'id_po' => $po->id_po,
            'nomor_po' => $po->nomor_po,
            'vendor' => $po->vendor?->nama_vendor,
            'nama_proyek' => $po->transaksi?->nama_proyek,
        ] : null;

        if ($this->canViewFinancials($user) && $detailPo !== null) {
            $payload['barang']['harga_beli'] = $detailPo->harga_beli;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapDiscrepancy(Ketidaksesuaian $disc): array
    {
        return [
            'id_ketidaksesuaian' => $disc->id_ketidaksesuaian,
            'id_detail_penerimaan' => $disc->id_detail_penerimaan,
            'jenis_ketidaksesuaian' => $disc->jenis_ketidaksesuaian,
            'jumlah_bermasalah' => $disc->jumlah_bermasalah,
            'deskripsi' => $disc->deskripsi,
            'tanggal_catat' => $disc->tanggal_catat?->toDateString(),
            'status' => $disc->status,
            'tindak_lanjut' => $disc->tindakLanjut->map(fn (TindakLanjut $followUp): array => [
                'id_tindak_lanjut' => $followUp->id_tindak_lanjut,
                'jenis_tindak_lanjut' => $followUp->jenis_tindak_lanjut,
                'tanggal_tindak_lanjut' => $followUp->tanggal_tindak_lanjut?->toDateString(),
                'hasil_tindak_lanjut' => $followUp->hasil_tindak_lanjut,
                'status' => $followUp->status,
                'keterangan' => $followUp->keterangan,
                'admin' => $followUp->pengguna?->nama,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function eagerLoadReceiving(bool $includeFinancials): array
    {
        $detailPoColumns = $includeFinancials ? self::FINANCIAL_DETAIL_PO_COLUMNS : self::OPERATIONAL_DETAIL_PO_COLUMNS;

        return [
            'pengguna:id_pengguna,nama,username,role',
            'purchaseOrder' => fn ($query) => $query->select(self::PO_COLUMNS),
            'purchaseOrder.vendor' => fn ($query) => $query->select(self::VENDOR_COLUMNS),
            'purchaseOrder.transaksi' => fn ($query) => $includeFinancials
                ? $query->with('klien')
                : $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
            'details' => fn ($query) => $query->orderBy('id_detail_penerimaan'),
            'details.detailPurchaseOrder' => fn ($query) => $query->select($detailPoColumns),
            'details.ketidaksesuaian' => fn ($query) => $query->orderBy('id_ketidaksesuaian'),
            'details.ketidaksesuaian.tindakLanjut' => fn ($query) => $query
                ->with('pengguna:id_pengguna,nama,username,role')
                ->orderBy('id_tindak_lanjut'),
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function eagerLoadDiscrepancy(bool $includeFinancials): array
    {
        $detailPoColumns = $includeFinancials ? self::FINANCIAL_DETAIL_PO_COLUMNS : self::OPERATIONAL_DETAIL_PO_COLUMNS;

        return [
            'pengguna:id_pengguna,nama,username,role',
            'detailPenerimaan',
            'detailPenerimaan.detailPurchaseOrder' => fn ($query) => $query->select($detailPoColumns),
            'detailPenerimaan.penerimaanBarang',
            'detailPenerimaan.penerimaanBarang.purchaseOrder' => fn ($query) => $query->select(self::PO_COLUMNS),
            'detailPenerimaan.penerimaanBarang.purchaseOrder.vendor' => fn ($query) => $query->select(self::VENDOR_COLUMNS),
            'detailPenerimaan.penerimaanBarang.purchaseOrder.transaksi' => fn ($query) => $includeFinancials
                ? $query->with('klien')
                : $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
            'tindakLanjut' => fn ($query) => $query
                ->with('pengguna:id_pengguna,nama,username,role')
                ->orderBy('id_tindak_lanjut'),
        ];
    }
}
