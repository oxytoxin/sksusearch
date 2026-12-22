<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryItemBudgetResource\Pages;
use App\Models\CategoryItemBudget;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoryItemBudgetResource extends Resource
{
    protected static ?string $model = CategoryItemBudget::class;

    protected static ?string $modelLabel = 'Category Items - Budget';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-information-circle';

    protected static ?int $navigationSort = 34;

    protected static ?string $navigationLabel = 'Account Titles  - Budget';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('budget_category_id')
                ->relationship('budgetCategory', 'name')
                ->required(),
                TextInput::make('uacs_code')->required(),
                TextInput::make('name')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('id')->label('ID')->searchable()->sortable(),
                TextColumn::make('budgetCategory.name')->label('Budget Category')->searchable()->sortable(),
                TextColumn::make('uacs_code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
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
            'index' => Pages\ListCategoryItemBudgets::route('/'),
            'create' => Pages\CreateCategoryItemBudget::route('/create'),
            'edit' => Pages\EditCategoryItemBudget::route('/{record}/edit'),
        ];
    }    
}
