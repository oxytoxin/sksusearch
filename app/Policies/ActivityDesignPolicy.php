<?php

namespace App\Policies;

use App\Enums\ActivityDesignStatus;
use App\Models\ActivityDesign;
use App\Models\User;

class ActivityDesignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employee');
    }

    public function view(User $user, ActivityDesign $design): bool
    {
        return $user->can('employee') && ($design->requisitioner_id === $user->id
            || $design->signatories()->where('signatory_id', $user->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->can('employee');
    }

    public function update(User $user, ActivityDesign $design): bool
    {
        return $user->can('employee') && $design->requisitioner_id === $user->id
            && in_array($design->status, [ActivityDesignStatus::DRAFT, ActivityDesignStatus::RETURNED], true);
    }

    public function delete(User $user, ActivityDesign $design): bool
    {
        return $this->update($user, $design) && $design->status === ActivityDesignStatus::DRAFT;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
