<?php

namespace App\Filament\Resources;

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
    protected static ?string $model = CategoryGroup::class;

    protected static ?string $modelLabel = 'Category Group';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 32;

    protected static ?string $navigationLabel = 'Account Groups';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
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
            ])
            ->toolbarActions([
                // Tables\Actions\DeleteBulkAction::make(),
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
