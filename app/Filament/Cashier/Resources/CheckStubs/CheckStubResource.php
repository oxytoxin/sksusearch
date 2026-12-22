<?php

namespace App\Filament\Cashier\Resources\CheckStubs;

use App\Filament\Cashier\Resources\BankAccounts\BankAccountResource;
use App\Filament\Cashier\Resources\CheckStubs\Pages\CreateCheckStub;
use App\Filament\Cashier\Resources\CheckStubs\Pages\ListCheckStubs;
use App\Filament\Cashier\Resources\CheckStubs\Pages\ViewCheckStub;
use App\Models\CheckStub;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CheckStubResource extends Resource
{
    protected static ?string $model = CheckStub::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'Check Ranges';

    protected static ?string $modelLabel = 'Check Range';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                BankAccountResource::accountSelect()->required(),
                TextInput::make('start_number')
                    ->label('First Check Number')
                    ->helperText('Include any leading zeros printed on the check.')
                    ->inputMode('numeric')
                    ->rule('digits_between:1,18')
                    ->required(),
                TextInput::make('end_number')
                    ->label('Last Check Number')
                    ->inputMode('numeric')
                    ->rule('digits_between:1,18')
                    ->required(),
            ])
            ->columns(3);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('bank_account.bank.name')->label('Bank'),
                TextEntry::make('bank_account.number')->label('Account Number'),
                TextEntry::make('start_number')->label('First Number')->formatStateUsing(self::padded(...)),
                TextEntry::make('end_number')->label('Last Number')->formatStateUsing(self::padded(...)),
                TextEntry::make('next_number')->state(fn (CheckStub $record) => $record->hasAvailableChecks() ? $record->nextSerialNumber() : null)->placeholder('None left'),
                TextEntry::make('consumed_count')->label('Used'),
                TextEntry::make('status'),
                TextEntry::make('exhausted_at')->dateTime()->placeholder('-'),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bank_account.bank.name')->label('Bank')->searchable(),
                TextColumn::make('bank_account.number')->label('Account')->searchable(),
                TextColumn::make('start_number')->label('First Number')->formatStateUsing(self::padded(...))->sortable(),
                TextColumn::make('end_number')->label('Last Number')->formatStateUsing(self::padded(...))->sortable(),
                TextColumn::make('next_number')->state(fn (CheckStub $record) => $record->hasAvailableChecks() ? $record->nextSerialNumber() : null)->placeholder('None left'),
                TextColumn::make('consumed_count')->label('Used')->sortable(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    private static function padded(string $state, CheckStub $record): string
    {
        return str_pad($state, $record->number_padding, '0', STR_PAD_LEFT);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCheckStubs::route('/'),
            'create' => CreateCheckStub::route('/create'),
            'view' => ViewCheckStub::route('/{record}'),
        ];
    }
}
