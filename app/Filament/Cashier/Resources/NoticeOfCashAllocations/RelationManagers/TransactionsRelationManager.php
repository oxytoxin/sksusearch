<?php

namespace App\Filament\Cashier\Resources\NoticeOfCashAllocations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'NCA Ledger';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->sinceOpening())
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('transacted_at')->label('Date')->date()->sortable(),
                TextColumn::make('type')->formatStateUsing(fn (string $state) => Str::headline($state)),
                TextColumn::make('issued_payment.serial_number')->label('Check/ADA No.')->searchable(),
                TextColumn::make('balance_change')->label('Amount')->money('PHP')->alignEnd(),
                TextColumn::make('resulting_balance')->label('Remaining')->money('PHP')->alignEnd(),
                TextColumn::make('posted_by.employee_information.full_name')->label('Posted by'),
                TextColumn::make('remarks')->wrap(),
            ]);
    }
}
