<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PenerimaanBarang;
use App\Models\User;

class PenerimaanBarangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::ADMIN,
            UserRole::DIREKTUR,
            UserRole::PENERIMA_LAPANGAN
        );
    }

    public function view(User $user, PenerimaanBarang $penerimaanBarang): bool
    {
        return $this->viewAny($user);
    }

    public function viewFinancials(User $user, ?PenerimaanBarang $penerimaanBarang = null): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DIREKTUR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::PENERIMA_LAPANGAN);
    }

    public function update(User $user, PenerimaanBarang $penerimaanBarang): bool
    {
        return false;
    }

    public function delete(User $user, PenerimaanBarang $penerimaanBarang): bool
    {
        return false;
    }
}
