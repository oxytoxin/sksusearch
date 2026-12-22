<?php

namespace App\Filament\Cashier\Resources\BankAccountTransactions\Pages;

use App\Filament\Cashier\Resources\BankAccountTransactions\BankAccountTransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListBankAccountTransactions extends ListRecords
{
    protected static string $resource = BankAccountTransactionResource::class;
}
