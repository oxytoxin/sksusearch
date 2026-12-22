<?php

namespace App\Actions\ActivityDesign;

use App\Enums\ActivityDesignSignatoryGroupStatus;
use App\Enums\ActivityDesignSignatoryStatus;
use App\Enums\ActivityDesignStatus;
use App\Models\ActivityDesign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitActivityDesign
{
    public static function execute(ActivityDesign $activityDesign, ?string $comments = null): void
    {
        DB::transaction(function () use ($activityDesign, $comments) {
            $design = ActivityDesign::lockForUpdate()->findOrFail($activityDesign->id);
            Gate::authorize('update', $design);

            $resubmitted = $design->status === ActivityDesignStatus::RETURNED;
            $groups = $design->signatory_groups()->with('signatories')->orderBy('order')->get();
            $signatories = $groups->flatMap->signatories;

            $signatories->where('status', ActivityDesignSignatoryStatus::RETURNED)
                ->each->update(['status' => ActivityDesignSignatoryStatus::IN_APPROVAL]);

            if ($groups->contains(fn ($group) => $group->signatories->isEmpty())
                || ! $signatories->contains('status', ActivityDesignSignatoryStatus::IN_APPROVAL)) {
                throw ValidationException::withMessages([
                    'signatory_groups' => 'Every signatory group needs a signatory, and at least one signatory must still approve.',
                ]);
            }

            $status = ActivityDesignSignatoryGroupStatus::IN_APPROVAL;
            foreach ($groups as $group) {
                if (! $group->signatories->contains('status', ActivityDesignSignatoryStatus::IN_APPROVAL)) {
                    $group->update(['status' => ActivityDesignSignatoryGroupStatus::APPROVED]);

                    continue;
                }

                $group->update(['status' => $status]);
                $status = ActivityDesignSignatoryGroupStatus::WAITING;
            }

            $design->activity_design_logs()->create([
                'remarks' => 'Activity design '.($resubmitted ? 'RESUBMITTED.' : 'SUBMITTED.'),
                'comments' => $comments,
            ]);
            $design->update(['status' => ActivityDesignStatus::IN_APPROVAL]);
        });
    }
}
