<?php

namespace App\Policies;

use App\Models\DisbursementVoucher;
use App\Models\User;

class DisbursementVoucherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employee');
    }

    public function view(User $user, DisbursementVoucher $voucher): bool
    {
        return $user->can('employee') && $voucher->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('employee');
    }

    public function update(User $user, DisbursementVoucher $voucher): bool
    {
        return $this->view($user, $voucher) && in_array($voucher->current_step_id, [1000, 2000], true)
            && ! $voucher->cheque_number && ! $voucher->for_cancellation && ! $voucher->closed_at;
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
