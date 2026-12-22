<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\TelephoneAccountNumberResource\Pages;
use App\Models\Campus;
use App\Models\TelephoneAccountNumber;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TelephoneAccountNumberResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = TelephoneAccountNumber::class;

    protected static ?string $recordTitleAttribute = 'account_number';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-phone';

    protected static ?int $navigationSort = 13;

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';

    protected static ?string $navigationLabel = 'Telephone Accounts';

    protected static function referenceNames(): array
    {
        return ['telephone_account_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campus_id')
                ->label('Campus')
                ->options(Campus::all()->pluck('name', 'id'))
                ->searchable()->required(),
                TextInput::make('supplier_name')->required(),
                TextInput::make('account_number')->required(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('campus.name')->searchable()->sortable(),
                TextColumn::make('supplier_name')->searchable()->sortable(),
                TextColumn::make('account_number')->searchable()->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                ->color('success'),
                static::deleteAction(),
            ])
            ->toolbarActions([
                static::deleteBulkAction(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTelephoneAccountNumbers::route('/'),
            'create' => Pages\CreateTelephoneAccountNumber::route('/create'),
            'edit' => Pages\EditTelephoneAccountNumber::route('/{record}/edit'),
        ];
    }
}
