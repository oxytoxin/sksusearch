<?php

namespace App\Policies;

use App\Models\User;

class CashierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['cashier.post', 'cashier.cancel', 'cashier.adjust', 'cashier.administer']);
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('cashier.administer');
    }

    public function update(User $user): bool
    {
        return $user->can('cashier.administer');
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
