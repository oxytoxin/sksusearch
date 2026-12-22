<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\InternetAccountNumberResource\Pages;
use App\Models\Campus;
use App\Models\InternetAccountNumber;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InternetAccountNumberResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = InternetAccountNumber::class;

    protected static ?string $recordTitleAttribute = 'account_number';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wifi';

    protected static ?int $navigationSort = 14;

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';

    protected static ?string $navigationLabel = 'Internet Accounts';

    protected static function referenceNames(): array
    {
        return ['internet_account_number'];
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
            'index' => Pages\ListInternetAccountNumbers::route('/'),
            'create' => Pages\CreateInternetAccountNumber::route('/create'),
            'edit' => Pages\EditInternetAccountNumber::route('/{record}/edit'),
        ];
    }
}
