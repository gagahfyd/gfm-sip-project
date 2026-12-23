<?php

namespace App\Services\Procurement;

use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\PenawaranVendor;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class PurchaseOrderReadService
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

    private const OPERATIONAL_DETAIL_COLUMNS = [
        'id_detail_po',
        'id_po',
        'id_detail_pengadaan',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
    ];

    private const FINANCIAL_DETAIL_COLUMNS = [
        'id_detail_po',
        'id_po',
        'id_detail_pengadaan',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
        'harga_beli',
    ];

    public function canViewFinancials(User $user, ?PurchaseOrder $purchaseOrder = null): bool
    {
        return $purchaseOrder !== null
            ? Gate::forUser($user)->allows('viewFinancials', $purchaseOrder)
            : Gate::forUser($user)->allows('viewFinancials', PurchaseOrder::class);
    }

    public function queryFor(User $user, ?string $search = null, ?string $status = null): Builder
    {
        Gate::forUser($user)->authorize('viewAny', PurchaseOrder::class);

        $includeFinancials = $this->canViewFinancials($user);
        $searchTerm = trim((string) $search);
        $statusFilter = trim((string) $status);

        if (! in_array($statusFilter, [PurchaseOrder::STATUS_DITERBITKAN, PurchaseOrder::STATUS_DITERIMA], true)) {
            $statusFilter = '';
        }

        return PurchaseOrder::query()
            ->select(self::PO_COLUMNS)
            ->with($this->eagerLoadFor($includeFinancials))
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $query) use ($searchTerm): void {
                    $query->where('nomor_po', 'like', "%{$searchTerm}%")
                        ->orWhereHas('vendor', fn (Builder $q) => $q->where('nama_vendor', 'like', "%{$searchTerm}%"))
                        ->orWhereHas('transaksi', function (Builder $q) use ($searchTerm): void {
                            $q->where('nomor_transaksi', 'like', "%{$searchTerm}%")
                                ->orWhere('nama_proyek', 'like', "%{$searchTerm}%");
                        });
                });
            })
            ->when($statusFilter !== '', fn (Builder $query) => $query->where('status_po', $statusFilter))
            ->orderByDesc('id_po');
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

    /**
     * @return Collection<int, TransaksiPengadaan>
     */
    public function eligibleTransactionsForAdmin(User $user): Collection
    {
        Gate::forUser($user)->authorize('create', PurchaseOrder::class);

        $candidates = TransaksiPengadaan::query()
            ->with([
                'klien',
                'kontrak',
                'details:id_detail_pengadaan,id_transaksi,jumlah',
            ])
            ->where('jenis_pengadaan', 'barang')
            ->whereHas('kontrak', function (Builder $query): void {
                $query->where('status_kontrak', 'valid')
                    ->whereNotNull('tanggal_validasi');
            })
            ->orderByDesc('id_transaksi')
            ->get();

        $allDetailIds = $candidates
            ->flatMap(fn (TransaksiPengadaan $trx) => $trx->details->pluck('id_detail_pengadaan'))
            ->all();

        $orderedByDetail = $this->orderedQuantitiesByDetailIds($allDetailIds);

        return $candidates
            ->filter(fn (TransaksiPengadaan $trx): bool => $this->hasUnallocatedDetails($trx->details, $orderedByDetail))
            ->values();
    }

    public function isFullyAllocatedEligibleTransaction(int $transaksiId, User $user): bool
    {
        Gate::forUser($user)->authorize('create', PurchaseOrder::class);

        $transaksi = TransaksiPengadaan::query()
            ->with('details:id_detail_pengadaan,id_transaksi,jumlah')
            ->whereKey($transaksiId)
            ->where('jenis_pengadaan', 'barang')
            ->whereHas('kontrak', function (Builder $query): void {
                $query->where('status_kontrak', 'valid')
                    ->whereNotNull('tanggal_validasi');
            })
            ->first();

        if ($transaksi === null || $transaksi->details->isEmpty()) {
            return false;
        }

        $orderedByDetail = $this->orderedQuantitiesByDetailIds(
            $transaksi->details->pluck('id_detail_pengadaan')->all()
        );

        return ! $this->hasUnallocatedDetails($transaksi->details, $orderedByDetail);
    }

    /**
     * @return array<int, array{
     *     id_vendor:int,
     *     nama_vendor:string,
     *     items:array<int, array{
     *         id_detail_pengadaan:int,
     *         nama_barang:string,
     *         spesifikasi:?string,
     *         satuan:string,
     *         jumlah_kebutuhan:int,
     *         sudah_dipesan:int,
     *         sisa_kebutuhan:int,
     *         harga_beli:string,
     *         harga_beli_cents:int
     *     }>
     * }>
     */
    public function buildCreationVendorGroups(TransaksiPengadaan $transaksi, User $user): array
    {
        Gate::forUser($user)->authorize('create', PurchaseOrder::class);

        $details = DetailPengadaan::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->with([
                'penawaranVendor' => fn ($query) => $query
                    ->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)
                    ->with('vendor'),
            ])
            ->orderBy('id_detail_pengadaan')
            ->get();

        $detailIds = $details->pluck('id_detail_pengadaan')->all();
        $orderedByDetail = $this->orderedQuantitiesByDetailIds($detailIds);

        $groups = [];

        foreach ($details as $detail) {
            if ($detail->penawaranVendor->count() !== 1) {
                continue;
            }

            /** @var PenawaranVendor $selectedOffer */
            $selectedOffer = $detail->penawaranVendor->first();
            $vendor = $selectedOffer->vendor;

            if ($vendor === null) {
                continue;
            }

            $offerPriceCents = Money::toCents($selectedOffer->harga_penawaran);
            $detailPriceCents = Money::toCents($detail->harga_beli);

            if ($offerPriceCents <= 0 || $offerPriceCents !== $detailPriceCents) {
                continue;
            }

            $ordered = (int) ($orderedByDetail[$detail->id_detail_pengadaan] ?? 0);
            $remaining = max(0, (int) $detail->jumlah - $ordered);
            $vendorId = (int) $vendor->id_vendor;

            if (! isset($groups[$vendorId])) {
                $groups[$vendorId] = [
                    'id_vendor' => $vendorId,
                    'nama_vendor' => (string) $vendor->nama_vendor,
                    'items' => [],
                ];
            }

            $groups[$vendorId]['items'][] = [
                'id_detail_pengadaan' => (int) $detail->id_detail_pengadaan,
                'nama_barang' => (string) $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'satuan' => (string) $detail->satuan,
                'jumlah_kebutuhan' => (int) $detail->jumlah,
                'sudah_dipesan' => $ordered,
                'sisa_kebutuhan' => $remaining,
                'harga_beli' => Money::toDecimal($offerPriceCents),
                'harga_beli_cents' => $offerPriceCents,
            ];
        }

        return array_values($groups);
    }

    /**
     * @param  array<int, int>  $detailIds
     * @return Collection<int, int|string>
     */
    private function orderedQuantitiesByDetailIds(array $detailIds): Collection
    {
        if ($detailIds === []) {
            return collect();
        }

        return DetailPurchaseOrder::query()
            ->selectRaw('id_detail_pengadaan, SUM(jumlah_pesan) as total_dipesan')
            ->whereIn('id_detail_pengadaan', $detailIds)
            ->groupBy('id_detail_pengadaan')
            ->pluck('total_dipesan', 'id_detail_pengadaan');
    }

    /**
     * @param  Collection<int, DetailPengadaan>  $details
     * @param  Collection<int, int|string>  $orderedByDetail
     */
    private function hasUnallocatedDetails(Collection $details, Collection $orderedByDetail): bool
    {
        if ($details->isEmpty()) {
            return false;
        }

        return $details->contains(function (DetailPengadaan $detail) use ($orderedByDetail): bool {
            $ordered = (int) ($orderedByDetail[$detail->id_detail_pengadaan] ?? 0);

            return (int) $detail->jumlah > $ordered;
        });
    }

    public function loadFor(PurchaseOrder $purchaseOrder, User $user): PurchaseOrder
    {
        Gate::forUser($user)->authorize('view', $purchaseOrder);

        $includeFinancials = $this->canViewFinancials($user, $purchaseOrder);

        return PurchaseOrder::query()
            ->select(self::PO_COLUMNS)
            ->with($this->eagerLoadFor($includeFinancials))
            ->whereKey($purchaseOrder->getKey())
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function presentSummary(PurchaseOrder $purchaseOrder, User $user): array
    {
        Gate::forUser($user)->authorize('view', $purchaseOrder);

        $includeFinancials = $this->canViewFinancials($user, $purchaseOrder);

        $payload = [
            'id_po' => $purchaseOrder->id_po,
            'nomor_po' => $purchaseOrder->nomor_po,
            'tanggal_po' => $purchaseOrder->tanggal_po?->toDateString(),
            'status_po' => $purchaseOrder->status_po,
            'vendor' => $purchaseOrder->vendor !== null ? [
                'id_vendor' => $purchaseOrder->vendor->id_vendor,
                'nama_vendor' => $purchaseOrder->vendor->nama_vendor,
            ] : null,
            'transaksi' => $purchaseOrder->transaksi !== null ? [
                'id_transaksi' => $purchaseOrder->transaksi->id_transaksi,
                'nomor_transaksi' => $purchaseOrder->transaksi->nomor_transaksi,
                'nama_proyek' => $purchaseOrder->transaksi->nama_proyek,
            ] : null,
            'jumlah_item' => $purchaseOrder->details->count(),
        ];

        if ($includeFinancials) {
            $payload['total_nilai'] = $purchaseOrder->totalNilai();
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function presentDetail(PurchaseOrder $purchaseOrder, User $user): array
    {
        $projected = $this->loadFor($purchaseOrder, $user);
        $includeFinancials = $this->canViewFinancials($user, $projected);

        $payload = $this->presentSummary($projected, $user);
        $payload['details'] = $projected->details->map(
            function (DetailPurchaseOrder $detail) use ($includeFinancials): array {
                $line = [
                    'id_detail_po' => $detail->id_detail_po,
                    'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                    'nama_barang' => $detail->nama_barang,
                    'spesifikasi' => $detail->spesifikasi,
                    'jumlah_pesan' => $detail->jumlah_pesan,
                    'satuan' => $detail->satuan,
                ];

                if ($includeFinancials) {
                    $line['harga_beli'] = $detail->harga_beli;
                    $line['subtotal'] = $detail->subtotal();
                }

                return $line;
            }
        )->values()->all();

        return $payload;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function eagerLoadFor(bool $includeFinancials): array
    {
        if (! $includeFinancials) {
            return [
                'vendor' => fn ($query) => $query->select(self::VENDOR_COLUMNS),
                'transaksi' => fn ($query) => $query->select(self::OPERATIONAL_TRANSAKSI_COLUMNS),
                'penerimaanBarang:id_penerimaan,id_po,status_penerimaan',
                'details' => fn ($query) => $query
                    ->select(self::OPERATIONAL_DETAIL_COLUMNS)
                    ->orderBy('id_detail_po'),
            ];
        }

        return [
            'vendor' => fn ($query) => $query->select(self::VENDOR_COLUMNS),
            'admin:id_pengguna,nama,username,role',
            'transaksi.klien',
            'details' => fn ($query) => $query
                ->select(self::FINANCIAL_DETAIL_COLUMNS)
                ->orderBy('id_detail_po'),
        ];
    }
}
