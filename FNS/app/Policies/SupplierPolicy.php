<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && in_array($user->role, ['admin', 'staff'], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $this->canManage($user);
    }
}
