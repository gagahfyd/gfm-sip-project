<?php

namespace App\Http\Requests\Workforce;

use App\Enums\UserRole;
use App\Models\Pks;
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;

class SubmitPksApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        if ($this->canReusePreparedDraftPdf()) {
            return [];
        }

        return [
            'upah' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'satuan_upah' => ['required', 'string', 'max:50'],
            'jadwal_kerja' => ['required', 'string', 'max:255'],
            'waktu_istirahat' => ['required', 'string', 'max:255'],
            'ketentuan_lembur' => ['required', 'string', 'max:255'],
            'lokasi_penempatan' => ['required', 'string', 'max:255'],
            'durasi_kerja' => ['required', 'string', 'max:255'],
            'fasilitas' => ['nullable', 'string', 'max:500'],
            'ketentuan_tambahan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function canReusePreparedDraftPdf(): bool
    {
        $pks = $this->route('pks');

        if (! $pks instanceof Pks || $pks->status_pks !== Pks::STATUS_DRAFT) {
            return false;
        }

        $hasAnyTermInput = $this->hasAny([
            'upah',
            'satuan_upah',
            'jadwal_kerja',
            'waktu_istirahat',
            'ketentuan_lembur',
            'lokasi_penempatan',
            'durasi_kerja',
            'fasilitas',
            'ketentuan_tambahan',
        ]);

        if ($hasAnyTermInput) {
            return false;
        }

        $disk = Storage::disk(PksService::PRIVATE_DISK);

        return $disk->exists($pks->draftPdfPath()) && $disk->exists($pks->stagedApprovedPdfPath());
    }

    public function attributes(): array
    {
        return [
            'upah' => 'upah',
            'satuan_upah' => 'satuan upah',
            'jadwal_kerja' => 'jadwal kerja',
            'waktu_istirahat' => 'waktu istirahat',
            'ketentuan_lembur' => 'ketentuan lembur',
            'lokasi_penempatan' => 'lokasi penempatan',
            'durasi_kerja' => 'durasi kerja',
            'fasilitas' => 'fasilitas kerja',
            'ketentuan_tambahan' => 'ketentuan tambahan',
        ];
    }
}
