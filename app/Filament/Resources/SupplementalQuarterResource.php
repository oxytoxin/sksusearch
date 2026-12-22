<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\SupplementalQuarterResource\Pages;
use App\Models\SupplementalQuarter;
use Filament\Actions\EditAction;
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
    use DeletesUnusedRecords;

    protected static ?string $model = SupplementalQuarter::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Supplementals';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 39;

    protected static ?string $navigationLabel = 'Supplementals';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    protected static function referenceNames(): array
    {
        return ['supplemental_quarter_id', 'suplemental_quarter_id', 'forwarded_to_supplemental_quarter'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(191),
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
            'index' => Pages\ListSupplementalQuarters::route('/'),
            'create' => Pages\CreateSupplementalQuarter::route('/create'),
            'edit' => Pages\EditSupplementalQuarter::route('/{record}/edit'),
        ];
    }    
}
