<?php

namespace App\Services\Workforce;

use App\Models\Pks;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PksReadService
{
    private const PKS_COLUMNS = [
        'id_pks',
        'id_transaksi',
        'id_tenaga_kerja',
        'nomor_pks',
        'tanggal_pembuatan',
        'tanggal_penandatanganan',
        'status_pks',
        'file_pks',
    ];

    private const TRANSAKSI_COLUMNS = [
        'id_transaksi',
        'id_klien',
        'nomor_transaksi',
        'tanggal_transaksi',
        'nama_proyek',
        'jenis_pengadaan',
        'status_transaksi',
    ];

    private const WORKER_COLUMNS = [
        'id_tenaga_kerja',
        'nama',
        'keahlian',
        'status',
    ];

    private const PLACEMENT_COLUMNS = [
        'id_penempatan',
        'id_pks',
        'posisi_pekerjaan',
        'lokasi_proyek',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_penempatan',
    ];

    public function queryFor(User $user, ?string $search = null, ?string $status = null): Builder
    {
        Gate::forUser($user)->authorize('viewAny', Pks::class);

        $searchTerm = trim((string) $search);
        $statusFilter = trim((string) $status);

        if (! in_array($statusFilter, Pks::STATUS_OPTIONS, true)) {
            $statusFilter = '';
        }

        return Pks::query()
            ->select(self::PKS_COLUMNS)
            ->with($this->eagerLoad())
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $q) use ($searchTerm): void {
                    $q->where('nomor_pks', 'like', "%{$searchTerm}%")
                        ->orWhereHas('tenagaKerja', fn (Builder $wq) => $wq->where('nama', 'like', "%{$searchTerm}%"))
                        ->orWhereHas('transaksi', function (Builder $tq) use ($searchTerm): void {
                            $tq->where('nomor_transaksi', 'like', "%{$searchTerm}%")
                                ->orWhere('nama_proyek', 'like', "%{$searchTerm}%");
                        });
                });
            })
            ->when($statusFilter !== '', fn (Builder $query) => $query->where('status_pks', $statusFilter))
            ->orderByDesc('id_pks');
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

    public function loadFor(Pks $pks, User $user): Pks
    {
        Gate::forUser($user)->authorize('view', $pks);

        return Pks::query()
            ->select(self::PKS_COLUMNS)
            ->with($this->eagerLoad())
            ->whereKey($pks->getKey())
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function presentSummary(Pks $pks, User $user): array
    {
        Gate::forUser($user)->authorize('view', $pks);

        $hasDocument = is_string($pks->file_pks) && $pks->file_pks !== '';
        $transaksi = $pks->transaksi;
        $worker = $pks->tenagaKerja;
        $placement = $pks->penempatanSdm;

        return [
            'id_pks' => $pks->id_pks,
            'nomor_pks' => $pks->nomor_pks,
            'tanggal_pembuatan' => $pks->tanggal_pembuatan?->toDateString(),
            'tanggal_penandatanganan' => $pks->tanggal_penandatanganan?->toDateString(),
            'status_pks' => $pks->status_pks,
            'has_signed_document' => $hasDocument,
            'download_url' => $hasDocument ? route('pks.dokumen', $pks) : null,
            'transaksi' => $transaksi !== null ? [
                'id_transaksi' => $transaksi->id_transaksi,
                'nomor_transaksi' => $transaksi->nomor_transaksi,
                'nama_proyek' => $transaksi->nama_proyek,
                'klien' => $transaksi->klien?->nama_perusahaan,
            ] : null,
            'tenaga_kerja' => $worker !== null ? [
                'id_tenaga_kerja' => $worker->id_tenaga_kerja,
                'nama' => $worker->nama,
                'keahlian' => $worker->keahlian,
                'status' => $worker->status,
            ] : null,
            'penempatan' => $placement !== null ? [
                'id_penempatan' => $placement->id_penempatan,
                'posisi_pekerjaan' => $placement->posisi_pekerjaan,
                'lokasi_proyek' => $placement->lokasi_proyek,
                'tanggal_mulai' => $placement->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $placement->tanggal_selesai?->toDateString(),
                'status_penempatan' => $placement->status_penempatan,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentDetail(Pks $pks, User $user): array
    {
        return $this->presentSummary($this->loadFor($pks, $user), $user);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function eagerLoad(): array
    {
        return [
            'transaksi' => fn ($query) => $query->select(self::TRANSAKSI_COLUMNS),
            'transaksi.klien:id_klien,nama_perusahaan',
            'tenagaKerja' => fn ($query) => $query->select(self::WORKER_COLUMNS),
            'penempatanSdm' => fn ($query) => $query->select(self::PLACEMENT_COLUMNS),
        ];
    }
}
