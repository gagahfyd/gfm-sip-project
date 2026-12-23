<?php

namespace App\Services\Workforce;

use App\Models\PenempatanSdm;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PenempatanSdmReadService
{
    private const PLACEMENT_COLUMNS = [
        'id_penempatan',
        'id_pks',
        'posisi_pekerjaan',
        'lokasi_proyek',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_penempatan',
    ];

    private const PKS_COLUMNS = [
        'id_pks',
        'id_transaksi',
        'id_tenaga_kerja',
        'nomor_pks',
        'tanggal_pembuatan',
        'tanggal_penandatanganan',
        'status_pks',
    ];

    private const TRANSAKSI_COLUMNS = [
        'id_transaksi',
        'id_klien',
        'nomor_transaksi',
        'tanggal_transaksi',
        'nama_proyek',
        'jenis_pengadaan',
    ];

    private const WORKER_COLUMNS = [
        'id_tenaga_kerja',
        'nama',
        'keahlian',
        'status',
    ];

    public function queryFor(User $user, ?string $search = null, ?string $status = null): Builder
    {
        Gate::forUser($user)->authorize('viewAny', PenempatanSdm::class);

        $searchTerm = trim((string) $search);
        $statusFilter = trim((string) $status);

        if (! in_array($statusFilter, PenempatanSdm::STATUS_OPTIONS, true)) {
            $statusFilter = '';
        }

        return PenempatanSdm::query()
            ->select(self::PLACEMENT_COLUMNS)
            ->with($this->eagerLoad())
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $q) use ($searchTerm): void {
                    $q->where('posisi_pekerjaan', 'like', "%{$searchTerm}%")
                        ->orWhere('lokasi_proyek', 'like', "%{$searchTerm}%")
                        ->orWhereHas('pks', function (Builder $pq) use ($searchTerm): void {
                            $pq->where('nomor_pks', 'like', "%{$searchTerm}%")
                                ->orWhereHas('tenagaKerja', fn (Builder $wq) => $wq->where('nama', 'like', "%{$searchTerm}%"))
                                ->orWhereHas('transaksi', function (Builder $tq) use ($searchTerm): void {
                                    $tq->where('nomor_transaksi', 'like', "%{$searchTerm}%")
                                        ->orWhere('nama_proyek', 'like', "%{$searchTerm}%");
                                });
                        });
                });
            })
            ->when($statusFilter !== '', fn (Builder $query) => $query->where('status_penempatan', $statusFilter))
            ->orderByDesc('id_penempatan');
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

    public function loadFor(PenempatanSdm $penempatan, User $user): PenempatanSdm
    {
        Gate::forUser($user)->authorize('view', $penempatan);

        return PenempatanSdm::query()
            ->select(self::PLACEMENT_COLUMNS)
            ->with($this->eagerLoad())
            ->whereKey($penempatan->getKey())
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function presentSummary(PenempatanSdm $penempatan, User $user): array
    {
        Gate::forUser($user)->authorize('view', $penempatan);

        $pks = $penempatan->pks;
        $worker = $pks?->tenagaKerja;
        $transaksi = $pks?->transaksi;

        return [
            'id_penempatan' => $penempatan->id_penempatan,
            'id_pks' => $penempatan->id_pks,
            'posisi_pekerjaan' => $penempatan->posisi_pekerjaan,
            'lokasi_proyek' => $penempatan->lokasi_proyek,
            'tanggal_mulai' => $penempatan->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $penempatan->tanggal_selesai?->toDateString(),
            'status_penempatan' => $penempatan->status_penempatan,
            'pks' => $pks !== null ? [
                'id_pks' => $pks->id_pks,
                'nomor_pks' => $pks->nomor_pks,
                'status_pks' => $pks->status_pks,
                'tanggal_penandatanganan' => $pks->tanggal_penandatanganan?->toDateString(),
            ] : null,
            'tenaga_kerja' => $worker !== null ? [
                'id_tenaga_kerja' => $worker->id_tenaga_kerja,
                'nama' => $worker->nama,
                'keahlian' => $worker->keahlian,
                'status' => $worker->status,
            ] : null,
            'transaksi' => $transaksi !== null ? [
                'id_transaksi' => $transaksi->id_transaksi,
                'nomor_transaksi' => $transaksi->nomor_transaksi,
                'nama_proyek' => $transaksi->nama_proyek,
                'klien' => $transaksi->klien?->nama_perusahaan,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentDetail(PenempatanSdm $penempatan, User $user): array
    {
        return $this->presentSummary($this->loadFor($penempatan, $user), $user);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function eagerLoad(): array
    {
        return [
            'pks' => fn ($query) => $query->select(self::PKS_COLUMNS),
            'pks.tenagaKerja' => fn ($query) => $query->select(self::WORKER_COLUMNS),
            'pks.transaksi' => fn ($query) => $query->select(self::TRANSAKSI_COLUMNS),
            'pks.transaksi.klien:id_klien,nama_perusahaan',
        ];
    }
}
