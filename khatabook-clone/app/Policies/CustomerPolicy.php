<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && in_array($user->role, ['admin', 'staff'], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->canManage($user);
    }
}
