<?php

namespace App\Filament\Cashier\Resources\BankAccountTransactions;

use App\Filament\Cashier\Resources\BankAccountTransactions\Pages\ListBankAccountTransactions;
use App\Filament\Cashier\Resources\BankAccountTransactions\Pages\ViewBankAccountTransaction;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class BankAccountTransactionResource extends Resource
{
    protected static ?string $model = BankAccountTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'Bank Ledger';

    protected static ?string $pluralModelLabel = 'Bank Ledger';

    protected static ?string $modelLabel = 'Bank Ledger Entry';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->sinceOpening();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('transacted_at')->label('Date')->date(),
                TextEntry::make('category')->formatStateUsing(self::categoryLabel(...)),
                TextEntry::make('bankAccount.bank.name')->label('Bank'),
                TextEntry::make('bankAccount.number')->label('Account'),
                TextEntry::make('balance_change')->label('Amount')->money('PHP'),
                TextEntry::make('resulting_balance')->label('Balance')->money('PHP'),
                TextEntry::make('posted_by.employee_information.full_name')->label('Posted by'),
                TextEntry::make('created_at')->label('Posted at')->dateTime(),
                TextEntry::make('remarks')->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bankAccount.bank.name')->label('Bank')->searchable(),
                TextColumn::make('bankAccount.number')->label('Account')->searchable(),
                ...self::entryColumns(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('bank_account_id')
                    ->label('Bank Account')
                    ->options(fn () => BankAccount::query()->pluck('number', 'id')),
                Filter::make('transacted_at')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn (Builder $query, string $date) => $query->where('transacted_at', '>=', $date))
                        ->when($data['until'], fn (Builder $query, string $date) => $query->where('transacted_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    private static function categoryLabel(string $state): string
    {
        return $state === BankAccountTransaction::CATEGORY_NCA_ALLOCATION ? 'NCA Allocation' : Str::headline($state);
    }

    public static function entryColumns(): array
    {
        return [
            TextColumn::make('transacted_at')->label('Date')->date()->sortable(),
            TextColumn::make('category')->formatStateUsing(self::categoryLabel(...)),
            TextColumn::make('balance_change')->label('Amount')->money('PHP')->alignEnd(),
            TextColumn::make('resulting_balance')->label('Balance')->money('PHP')->alignEnd(),
            TextColumn::make('posted_by.employee_information.full_name')->label('Posted by'),
            TextColumn::make('remarks')->wrap(),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBankAccountTransactions::route('/'),
            'view' => ViewBankAccountTransaction::route('/{record}'),
        ];
    }
}
