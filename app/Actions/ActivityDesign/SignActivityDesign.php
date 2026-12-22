<?php

namespace App\Actions\ActivityDesign;

use App\Enums\ActivityDesignSignatoryGroupStatus;
use App\Enums\ActivityDesignSignatoryStatus;
use App\Enums\ActivityDesignStatus;
use App\Models\ActivityDesign;
use App\Models\ActivityDesignSignatory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SignActivityDesign
{
    public static function execute(ActivityDesignSignatory $activityDesignSignatory, ActivityDesignSignatoryStatus $decision, ?string $comments = null): void
    {
        $designId = $activityDesignSignatory->signatory_group->activity_design_id;

        DB::transaction(function () use ($activityDesignSignatory, $designId, $decision, $comments) {
            $design = ActivityDesign::lockForUpdate()->findOrFail($designId);
            $signatory = ActivityDesignSignatory::query()->toSign(Auth::id())->find($activityDesignSignatory->id)
                ?? throw new AuthorizationException('This activity design is not waiting for your signature.');

            $signatory->update(['status' => $decision]);

            match ($decision) {
                ActivityDesignSignatoryStatus::APPROVED => self::advance($design, $signatory),
                ActivityDesignSignatoryStatus::RETURNED => $design->update(['status' => ActivityDesignStatus::RETURNED]),
                ActivityDesignSignatoryStatus::REJECTED => self::reject($design, $signatory),
            };

            $signatory->activity_design_logs()->create([
                'activity_design_id' => $design->id,
                'remarks' => $signatory->user->employee_information->full_name." {$decision->name} this activity design.",
                'comments' => $comments,
            ]);
        });
    }

    private static function advance(ActivityDesign $design, ActivityDesignSignatory $signatory): void
    {
        $group = $signatory->signatory_group;

        if ($group->signatories()->where('status', ActivityDesignSignatoryStatus::IN_APPROVAL)->exists()) {
            return;
        }

        $group->update(['status' => ActivityDesignSignatoryGroupStatus::APPROVED]);

        $next = $design->signatory_groups()
            ->whereRelation('signatories', 'status', ActivityDesignSignatoryStatus::IN_APPROVAL)
            ->orderBy('order')
            ->first();

        $next
            ? $next->update(['status' => ActivityDesignSignatoryGroupStatus::IN_APPROVAL])
            : $design->update(['status' => ActivityDesignStatus::APPROVED]);
    }

    private static function reject(ActivityDesign $design, ActivityDesignSignatory $signatory): void
    {
        $signatory->signatory_group->update(['status' => ActivityDesignSignatoryGroupStatus::REJECTED]);
        $design->update(['status' => ActivityDesignStatus::REJECTED]);
    }
}
