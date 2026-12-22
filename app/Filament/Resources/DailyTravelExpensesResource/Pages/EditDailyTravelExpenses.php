<?php

namespace App\Filament\Resources\DailyTravelExpensesResource\Pages;

use App\Filament\Resources\DailyTravelExpensesResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDailyTravelExpenses extends EditRecord
{
    protected static string $resource = DailyTravelExpensesResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update([
            'amount' => strtoupper($data['amount']),
        ]);

         return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            // Actions\DeleteAction::make(),
        ];
    }
}
