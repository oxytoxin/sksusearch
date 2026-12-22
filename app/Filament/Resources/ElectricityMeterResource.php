<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\ElectricityMeterResource\Pages;
use App\Models\Campus;
use App\Models\ElectricityMeter;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ElectricityMeterResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = ElectricityMeter::class;

    protected static ?string $recordTitleAttribute = 'meter_number';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?int $navigationSort = 11;

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';

    protected static function referenceNames(): array
    {
        return ['electricity_utility_type'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campus_id')
                ->label('Campus')
                ->options(Campus::all()->pluck('name', 'id'))
                ->searchable()->required(),
                TextInput::make('supplier_name')->required(),
                TextInput::make('meter_number')->required(),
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
                TextColumn::make('campus.name')->searchable()->sortable(),
                TextColumn::make('supplier_name')->searchable()->sortable(),
                TextColumn::make('meter_number')->searchable()->sortable(),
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
            'index' => Pages\ListElectricityMeters::route('/'),
            'create' => Pages\CreateElectricityMeter::route('/create'),
            'edit' => Pages\EditElectricityMeter::route('/{record}/edit'),
        ];
    }
}
