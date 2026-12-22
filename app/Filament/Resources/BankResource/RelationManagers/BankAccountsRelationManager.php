<?php

namespace App\Filament\Resources\BankResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class BankAccountsRelationManager extends RelationManager
{
    protected static string $relationship = 'bank_accounts';

    protected static ?string $title = 'Bank Accounts';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->required()
                    ->maxLength(191)
                    ->unique(modifyRuleUsing: fn (Unique $rule) => $rule->where('bank_id', $this->getOwnerRecord()->getKey())),
                Select::make('fund_cluster_groups')
                    ->label('Fund Cluster Groups')
                    ->multiple()
                    ->relationship('fund_cluster_groups', 'name')
                    ->preload()
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->searchable(),
                TextColumn::make('fund_cluster_groups.name')->label('Fund Cluster Groups')->badge(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
