<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PenempatanSdm;
use App\Models\User;

class PenempatanSdmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DIREKTUR);
    }

    public function view(User $user, PenempatanSdm $penempatanSdm): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function activate(User $user, PenempatanSdm $penempatanSdm): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function complete(User $user, PenempatanSdm $penempatanSdm): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function update(User $user, PenempatanSdm $penempatanSdm): bool
    {
        return false;
    }

    public function delete(User $user, PenempatanSdm $penempatanSdm): bool
    {
        return false;
    }
}
