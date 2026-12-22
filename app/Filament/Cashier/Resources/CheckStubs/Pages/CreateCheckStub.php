<?php

namespace App\Filament\Cashier\Resources\CheckStubs\Pages;

use App\Actions\Cashier\RegisterCheckStub;
use App\Filament\Cashier\Concerns\ShowsCashierErrors;
use App\Filament\Cashier\Resources\CheckStubs\CheckStubResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCheckStub extends CreateRecord
{
    use ShowsCashierErrors;

    protected static string $resource = CheckStubResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return $this->showCashierErrors(fn () => RegisterCheckStub::handle(
            bankAccountId: $data['bank_account_id'],
            startNumber: $data['start_number'],
            endNumber: $data['end_number'],
        ));
    }
}
