<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Pages;

use App\Filament\Employee\Resources\ActivityDesigns\ActivityDesignResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditActivityDesign extends EditRecord
{
    protected static string $resource = ActivityDesignResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $kept = collect($this->data['signatory_groups'])->flatMap(fn (array $group) => array_keys($group['signatories'] ?? []));
        $acted = $this->record->signatories()->has('activity_design_logs')->get()->toBase()->map(fn ($signatory) => "record-$signatory->id");

        if ($acted->diff($kept)->isNotEmpty()) {
            Notification::make()->danger()->title('A signatory who has already acted cannot be removed.')->send();
            $this->halt();
        }
    }

    protected function afterSave(): void
    {
        $this->record->update(['total_amount' => $this->record->particulars()->sum('amount')]);
    }
}
