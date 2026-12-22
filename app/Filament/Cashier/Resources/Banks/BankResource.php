<?php

namespace App\Filament\Cashier\Resources\Banks;

use App\Filament\Cashier\Resources\Banks\Pages\CreateBank;
use App\Filament\Cashier\Resources\Banks\Pages\EditBank;
use App\Filament\Cashier\Resources\Banks\Pages\ListBanks;
use App\Filament\Cashier\Resources\Banks\Pages\ViewBank;
use App\Models\Bank;
use App\Models\BankAccountTransaction;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class BankResource extends Resource
{
    protected static ?string $model = Bank::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'Banks';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return parent::canAccess() && Gate::allows('viewAny', BankAccountTransaction::class);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(191),
            TextInput::make('branch')->required()->maxLength(191),
            TextInput::make('address')->required()->maxLength(191),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name'),
            TextEntry::make('branch'),
            TextEntry::make('address'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('branch')->searchable(),
                TextColumn::make('address')->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBanks::route('/'),
            'create' => CreateBank::route('/create'),
            'view' => ViewBank::route('/{record}'),
            'edit' => EditBank::route('/{record}/edit'),
        ];
    }
}
