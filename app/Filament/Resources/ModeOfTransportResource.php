<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\ModeOfTransportResource\Pages;
use App\Models\Mot;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ModeOfTransportResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = Mot::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Mode Of Transport';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 16;

    protected static ?string $navigationLabel = 'Mode Of Transport';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    protected static function referenceNames(): array
    {
        return ['mot_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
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
                TextColumn::make('name')->searchable()->sortable(),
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
            'index' => Pages\ListModeOfTransports::route('/'),
            'create' => Pages\CreateModeOfTransport::route('/create'),
            'edit' => Pages\EditModeOfTransport::route('/{record}/edit'),
        ];
    }
}
