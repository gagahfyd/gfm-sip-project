<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::ADMIN,
            UserRole::DIREKTUR,
            UserRole::PENERIMA_LAPANGAN
        );
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $this->viewAny($user);
    }

    public function viewFinancials(User $user, ?PurchaseOrder $purchaseOrder = null): bool
    {
        return $user->hasRole(UserRole::ADMIN, UserRole::DIREKTUR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ADMIN);
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return false;
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return false;
    }
}
