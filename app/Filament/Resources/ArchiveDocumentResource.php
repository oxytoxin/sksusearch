<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveDocumentResource\Pages;
use App\Models\ArchiveDocument;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ArchiveDocumentResource extends Resource
{
    protected static ?string $model = ArchiveDocument::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'Archive Documents';

    protected static ?int $navigationSort = 21;

    protected static string | \UnitEnum | null $navigationGroup = 'Archives';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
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
                TextColumn::make('name')
                    ->label('Name')->searchable()->sortable()
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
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
            'index' => Pages\ListArchiveDocuments::route('/'),
            'create' => Pages\CreateArchiveDocument::route('/create'),
            'edit' => Pages\EditArchiveDocument::route('/{record}/edit'),
        ];
    }
}
