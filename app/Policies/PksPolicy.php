<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pks;
use App\Models\User;

class PksPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DIREKTUR);
    }

    public function view(User $user, Pks $pks): bool
    {
        return $this->viewAny($user);
    }

    public function downloadDocument(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DIREKTUR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function update(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function delete(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function markWaitingSignature(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function uploadSignedDocument(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function submitForApproval(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function reviewApproval(User $user, Pks $pks): bool
    {
        return $user->hasRole(UserRole::DIREKTUR);
    }
}
