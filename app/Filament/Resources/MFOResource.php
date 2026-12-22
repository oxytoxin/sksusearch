<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MFOResource\Pages;
use App\Models\MFO;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MFOResource extends Resource
{
    protected static ?string $model = MFO::class;

    protected static ?string $modelLabel = 'MFO';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'MFO';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code'),
                TextInput::make('name'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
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
            'index' => Pages\ListMFOS::route('/'),
            'create' => Pages\CreateMFO::route('/create'),
            'edit' => Pages\EditMFO::route('/{record}/edit'),
        ];
    }
}
