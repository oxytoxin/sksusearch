<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErrorQueryResource\Pages;
use App\Models\ErrorQuery;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ErrorQueryResource extends Resource
{
    protected static ?string $model = ErrorQuery::class;

    protected static ?string $modelLabel = 'Error Queries';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-x-circle';

    protected static ?int $navigationSort = 37;

    protected static ?string $navigationLabel = 'Error Queries';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('description'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('description')->searchable()->sortable(),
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
            'index' => Pages\ListErrorQueries::route('/'),
            'create' => Pages\CreateErrorQuery::route('/create'),
            'edit' => Pages\EditErrorQuery::route('/{record}/edit'),
        ];
    }
}
