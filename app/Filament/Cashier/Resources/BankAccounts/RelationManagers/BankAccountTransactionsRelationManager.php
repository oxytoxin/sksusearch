<?php

namespace App\Filament\Cashier\Resources\BankAccounts\RelationManagers;

use App\Filament\Cashier\Resources\BankAccountTransactions\BankAccountTransactionResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class BankAccountTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Bank Ledger';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->sinceOpening())
            ->defaultSort('id', 'desc')
            ->columns(BankAccountTransactionResource::entryColumns());
    }
}
