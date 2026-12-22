<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Actions;

use App\Actions\ActivityDesign\SignActivityDesign;
use App\Actions\ActivityDesign\SubmitActivityDesign;
use App\Enums\ActivityDesignSignatoryStatus;
use App\Filament\Employee\Resources\SubmittedActivityDesigns\SubmittedActivityDesignResource;
use App\Models\ActivityDesign;
use App\Models\ActivityDesignSignatory;
use App\Models\Attachment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ActivityDesignActions
{
    public static function submit(): Action
    {
        return Action::make('submit')
            ->authorize('update')
            ->requiresConfirmation()
            ->schema([Textarea::make('comments')])
            ->action(function (ActivityDesign $record, array $data, Action $action) {
                try {
                    SubmitActivityDesign::execute($record, $data['comments']);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }

                $action->redirect(SubmittedActivityDesignResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function approve(): Action
    {
        return self::sign('approve', ActivityDesignSignatoryStatus::APPROVED);
    }

    public static function reject(): Action
    {
        return self::sign('reject', ActivityDesignSignatoryStatus::REJECTED)->color('danger');
    }

    public static function return(): Action
    {
        return self::sign('return', ActivityDesignSignatoryStatus::RETURNED)->color('warning');
    }

    public static function download(): Action
    {
        return Action::make('download')
            ->icon('heroicon-o-arrow-down-on-square')
            ->action(fn (Attachment $record) => self::downloadAttachment($record));
    }

    public static function downloadAttachment(Attachment $attachment)
    {
        if (! Storage::disk('local')->exists($attachment->path)) {
            Notification::make()->danger()->title('This file is missing from storage.')->send();

            return null;
        }

        return Storage::disk('local')->download($attachment->path, $attachment->file_name);
    }

    private static function sign(string $name, ActivityDesignSignatoryStatus $decision): Action
    {
        return Action::make($name)
            ->button()
            ->requiresConfirmation()
            ->schema([Textarea::make('comments')])
            ->visible(fn (ActivityDesignSignatory $record) => ActivityDesignSignatory::query()->toSign(Auth::id())->whereKey($record->id)->exists())
            ->action(function (ActivityDesignSignatory $record, array $data, ViewRecord $livewire) use ($decision) {
                SignActivityDesign::execute($record, $decision, $data['comments']);
                $livewire->getRecord()->refresh();
            });
    }
}
