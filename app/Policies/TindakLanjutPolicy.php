<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TindakLanjut;
use App\Models\User;

class TindakLanjutPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::ADMIN,
            UserRole::DIREKTUR,
            UserRole::PENERIMA_LAPANGAN
        );
    }

    public function view(User $user, TindakLanjut $tindakLanjut): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function update(User $user, TindakLanjut $tindakLanjut): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function delete(User $user, TindakLanjut $tindakLanjut): bool
    {
        return false;
    }

    public function resolveDiscrepancy(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }
}
