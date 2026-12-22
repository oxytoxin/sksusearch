<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DailyTravelExpensesResource\Pages;
use App\Models\Dte;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DailyTravelExpensesResource extends Resource
{
    protected static ?string $model = Dte::class;

    protected static ?string $modelLabel = 'Daily Travel Expenses (DTE)';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?int $navigationSort = 14;

    protected static ?string $navigationLabel = 'Daily Travel Expenses (DTE)';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('philippine_region_id')
                    ->label('Region')
                    ->relationship('philippine_region', 'region_description')
                    ->disabled(),
                TextInput::make('amount')->integer()->minValue(0)->required(),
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
                TextColumn::make('amount')->searchable()->sortable(),
                TextColumn::make('philippine_region.region_description')->label('Region')->searchable()->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                ->color('success'),
            ])
            ->toolbarActions([
                // Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListDailyTravelExpenses::route('/'),
            'create' => Pages\CreateDailyTravelExpenses::route('/create'),
            'edit' => Pages\EditDailyTravelExpenses::route('/{record}/edit'),
        ];
    }    
}
