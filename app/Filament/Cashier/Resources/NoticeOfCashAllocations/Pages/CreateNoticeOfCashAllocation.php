<?php

namespace App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages;

use App\Actions\Cashier\RegisterNoticeOfCashAllocation;
use App\Filament\Cashier\Concerns\ShowsCashierErrors;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\NoticeOfCashAllocationResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateNoticeOfCashAllocation extends CreateRecord
{
    use ShowsCashierErrors;

    protected static string $resource = NoticeOfCashAllocationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return $this->showCashierErrors(fn () => RegisterNoticeOfCashAllocation::handle(
            number: $data['number'],
            amount: $data['allocated_amount'],
            allocatedAt: $data['allocated_at'],
            expiryDate: $data['expiry_date'],
            bankAccountId: $data['bank_account_id'],
            description: $data['description'] ?? null,
        ));
    }
}
