<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && in_array($user->role, ['admin', 'staff'], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->canManage($user);
    }
}
