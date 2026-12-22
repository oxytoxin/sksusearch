<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\VehicleResource\Pages;
use App\Models\Vehicle;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VehicleResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = Vehicle::class;

    protected static ?string $recordTitleAttribute = 'model';

    protected static ?string $modelLabel = 'Vehicle';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 18;

    protected static ?string $navigationLabel = 'Vehicles (Motorpool)';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    protected static function referenceNames(): array
    {
        return ['vehicle_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('model')->required(),
                TextInput::make('plate_number')->required(),
                Select::make('campus_id')
                ->required()
                ->relationship('campus', 'name')
                ->label('Campus'),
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
                TextColumn::make('model')->searchable()->sortable(),
                TextColumn::make('plate_number')->searchable()->sortable(),
                TextColumn::make('campus.name')->searchable()->sortable(),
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
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
