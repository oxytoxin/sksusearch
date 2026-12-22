<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CityResource\Pages;
use App\Models\PhilippineCity;
use App\Models\PhilippineProvince;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CityResource extends Resource
{
    protected static ?string $model = PhilippineCity::class;

    protected static ?string $recordTitleAttribute = 'city_municipality_description';

    protected static ?string $modelLabel = 'Cities / Municipalities';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-hashtag';

    protected static ?int $navigationSort = 13;

    protected static ?string $navigationLabel = 'Cities / Municipalities';

    protected static string | \UnitEnum | null $navigationGroup = 'Places';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('province_code')
                    ->label('Province')
                    ->options(PhilippineProvince::pluck('province_description', 'province_code'))
                    ->searchable()
                    ->required(),
                TextInput::make('city_municipality_description')->required()->maxLength(191),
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
                TextColumn::make('province.region.region_description')
                    ->label('Region')
                    ->searchable(),
                TextColumn::make('province.province_description')
                    ->label('Province')
                    ->searchable(),
                TextColumn::make('city_municipality_description')
                    ->label('Name')
                    ->searchable(),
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
            'index' => Pages\ListCities::route('/'),
            'create' => Pages\CreateCity::route('/create'),
            'edit' => Pages\EditCity::route('/{record}/edit'),
        ];
    }
}
