<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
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
    use DeletesUnusedRecords;

    protected static ?string $model = CategoryItemBudget::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Category Items - Budget';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-information-circle';

    protected static ?int $navigationSort = 34;

    protected static ?string $navigationLabel = 'Account Titles  - Budget';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    protected static function referenceNames(): array
    {
        return ['category_item_budget_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('budget_category_id')
                ->relationship('budgetCategory', 'name')
                ->required(),
                TextInput::make('uacs_code')->label('UACS Code')->required(),
                TextInput::make('name')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('id')->label('ID')->searchable()->sortable(),
                TextColumn::make('budgetCategory.name')->wrap()->label('Budget Category')->searchable()->sortable(),
                TextColumn::make('uacs_code')->label('UACS Code')->searchable()->sortable(),
                TextColumn::make('name')->wrap()->searchable()->sortable(),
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
            'index' => Pages\ListCategoryItemBudgets::route('/'),
            'create' => Pages\CreateCategoryItemBudget::route('/create'),
            'edit' => Pages\EditCategoryItemBudget::route('/{record}/edit'),
        ];
    }    
}
