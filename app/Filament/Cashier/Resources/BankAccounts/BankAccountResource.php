<?php

namespace App\Filament\Cashier\Resources\BankAccounts;

use App\Filament\Cashier\Resources\BankAccounts\Pages\CreateBankAccount;
use App\Filament\Cashier\Resources\BankAccounts\Pages\EditBankAccount;
use App\Filament\Cashier\Resources\BankAccounts\Pages\ListBankAccounts;
use App\Filament\Cashier\Resources\BankAccounts\Pages\ViewBankAccount;
use App\Filament\Cashier\Resources\BankAccounts\RelationManagers\BankAccountTransactionsRelationManager;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class BankAccountResource extends Resource
{
    protected static ?string $model = BankAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'Bank Accounts';

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        return parent::canAccess() && Gate::allows('viewAny', BankAccountTransaction::class);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bank_id')
                ->label('Bank')
                ->options(fn () => Bank::query()->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('number')
                ->required()
                ->maxLength(191)
                ->unique(modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('bank_id', $get('bank_id'))),
            Select::make('fund_cluster_groups')
                ->label('Fund Cluster Groups')
                ->multiple()
                ->relationship('fund_cluster_groups', 'name')
                ->preload()
                ->required(),
        ])->columns(2);
    }

    public static function accountSelect(?Closure $scope = null): Select
    {
        return Select::make('bank_account_id')
            ->label('Bank Account')
            ->options(fn () => BankAccount::query()
                ->with('bank')
                ->when($scope !== null, $scope)
                ->get()
                ->mapWithKeys(fn (BankAccount $account) => [
                    $account->id => $account->bank?->name.' - '.$account->number,
                ]))
            ->searchable();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('bank.name')->label('Bank'),
            TextEntry::make('number')->label('Account Number'),
            TextEntry::make('balance')->money('PHP'),
            TextEntry::make('fund_cluster_groups.name')->label('Fund Cluster Groups')->badge(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bank.name')->label('Bank')->searchable(),
                TextColumn::make('number')->searchable(),
                TextColumn::make('balance')->money('PHP')->sortable(),
                TextColumn::make('fund_cluster_groups.name')->label('Fund Groups')->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            BankAccountTransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBankAccounts::route('/'),
            'create' => CreateBankAccount::route('/create'),
            'view' => ViewBankAccount::route('/{record}'),
            'edit' => EditBankAccount::route('/{record}/edit'),
        ];
    }
}
