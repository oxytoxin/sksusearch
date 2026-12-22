<?php

namespace App\Filament\Cashier\Resources\NoticeOfCashAllocations;

use App\Filament\Cashier\Resources\BankAccounts\BankAccountResource;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages\CreateNoticeOfCashAllocation;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages\ListNoticeOfCashAllocations;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages\ViewNoticeOfCashAllocation;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\RelationManagers\TransactionsRelationManager;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NoticeOfCashAllocationResource extends Resource
{
    protected static ?string $model = NoticeOfCashAllocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'NCAs';

    protected static ?string $modelLabel = 'NCA';

    protected static ?string $pluralModelLabel = 'NCAs';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('NCA Number')
                    ->required()
                    ->maxLength(255),
                BankAccountResource::accountSelect(fn ($query) => $query
                    ->whereHas('fund_cluster_groups', fn ($query) => $query->where('name', '101')))
                    ->required(),
                TextInput::make('allocated_amount')
                    ->label('Amount')
                    ->numeric()
                    ->prefix('₱')
                    ->minValue(0.01)
                    ->rule('decimal:0,2')
                    ->required(),
                DatePicker::make('allocated_at')
                    ->label('NCA Date')
                    ->default(fn () => today())
                    ->minDate(fn () => NoticeOfCashAllocationTransaction::cashierOpeningDate())
                    ->maxDate(fn () => today())
                    ->required(),
                DatePicker::make('expiry_date')
                    ->afterOrEqual('allocated_at')
                    ->required(),
                Textarea::make('description')
                    ->label('Remarks')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('number')->label('NCA Number'),
                TextEntry::make('bank_account.bank.name')->label('Bank'),
                TextEntry::make('bank_account.number')->label('Account Number'),
                TextEntry::make('allocated_amount')->money('PHP'),
                TextEntry::make('remaining_amount')->money('PHP'),
                TextEntry::make('allocated_at')->date(),
                TextEntry::make('expiry_date')->date(),
                TextEntry::make('status')->badge(),
                TextEntry::make('description')->label('Remarks')->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('NCA Number')->searchable(),
                TextColumn::make('bank_account.bank.name')->label('Bank')->searchable(),
                TextColumn::make('bank_account.number')->label('Account')->searchable(),
                TextColumn::make('allocated_amount')->money('PHP')->sortable(),
                TextColumn::make('remaining_amount')->money('PHP')->sortable(),
                TextColumn::make('allocated_at')->date()->sortable(),
                TextColumn::make('expiry_date')->date()->sortable(),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('allocated_at', 'desc')
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNoticeOfCashAllocations::route('/'),
            'create' => CreateNoticeOfCashAllocation::route('/create'),
            'view' => ViewNoticeOfCashAllocation::route('/{record}'),
        ];
    }
}
