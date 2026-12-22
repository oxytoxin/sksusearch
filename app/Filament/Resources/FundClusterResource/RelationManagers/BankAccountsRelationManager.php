<?php

namespace App\Filament\Resources\FundClusterResource\RelationManagers;

use App\Filament\Resources\BankResource;
use App\Models\BankAccount;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Gate;

class BankAccountsRelationManager extends RelationManager
{
    protected static string $relationship = 'bank_accounts';

    protected static ?string $title = 'Bank Accounts';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->fund_cluster_group && Gate::allows('viewAny', BankAccount::class);
    }

    public function getRelationship(): BelongsToMany
    {
        return $this->getOwnerRecord()->fund_cluster_group->bank_accounts();
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(fn () => "Accounts of parent fund {$this->getOwnerRecord()->fund_cluster_group->name}, shared by all of its fund clusters. To change an account's parent funds, open its bank.")
            ->recordTitleAttribute('number')
            ->recordUrl(fn (BankAccount $record) => BankResource::getUrl('edit', ['record' => $record->bank_id]))
            ->columns([
                TextColumn::make('bank.name')->label('Bank')->searchable(),
                TextColumn::make('number')->searchable(),
            ]);
    }
}
