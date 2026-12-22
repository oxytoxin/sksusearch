<?php

namespace App\Filament\Cashier\Resources\BankAccounts\Pages;

use App\Filament\Cashier\Resources\BankAccounts\BankAccountResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBankAccount extends CreateRecord
{
    protected static string $resource = BankAccountResource::class;
}
