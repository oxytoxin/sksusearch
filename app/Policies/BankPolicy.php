<?php

namespace App\Policies;

use App\Models\User;
use Filament\Facades\Filament;

class BankPolicy extends CashierPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->managesBanks($user) || parent::viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->managesBanks($user);
    }

    public function update(User $user): bool
    {
        return $this->managesBanks($user);
    }

    private function managesBanks(User $user): bool
    {
        return $user->can('cashier.administer') || $user->canAccessPanel(Filament::getPanel('admin'));
    }
}
