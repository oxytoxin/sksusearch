<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\CategoryGroupResource\Pages;
use App\Models\CategoryGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CategoryGroupResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = CategoryGroup::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Category Group';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 32;

    protected static ?string $navigationLabel = 'Account Groups';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    protected static function referenceNames(): array
    {
        return ['category_group_id', 'title_group'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(191),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('id')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                ToggleColumn::make('is_active')->label('Active')->disabled(),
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
            ])->reorderable('sort_id');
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
            'index' => Pages\ListCategoryGroups::route('/'),
            'create' => Pages\CreateCategoryGroup::route('/create'),
            'edit' => Pages\EditCategoryGroup::route('/{record}/edit'),
        ];
    }
}
