<?php

namespace App\Policies;

use App\Models\User;

class NoticeOfCashAllocationPolicy extends CashierPolicy
{
    public function create(User $user): bool
    {
        return $user->can('cashier.post');
    }

    public function update(User $user): bool
    {
        return false;
    }
}
