<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplementalQuarterResource\Pages;
use App\Models\SupplementalQuarter;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SupplementalQuarterResource extends Resource
{
    protected static ?string $model = SupplementalQuarter::class;

    protected static ?string $modelLabel = 'Supplementals';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 39;

    protected static ?string $navigationLabel = 'Supplementals';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
                Toggle::make('is_active')->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                ToggleColumn::make('is_active')
            ])
            ->filters([
                //
            ])
            ->recordActions([
                //Tables\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                //Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListSupplementalQuarters::route('/'),
            'create' => Pages\CreateSupplementalQuarter::route('/create'),
            'edit' => Pages\EditSupplementalQuarter::route('/{record}/edit'),
        ];
    }    
}
