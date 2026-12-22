<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProvinceResource\Pages;
use App\Models\PhilippineProvince;
use App\Models\PhilippineRegion;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProvinceResource extends Resource
{
    protected static ?string $model = PhilippineProvince::class;

    protected static ?string $recordTitleAttribute = 'province_description';

    protected static ?string $modelLabel = 'Provinces';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-hashtag';

    protected static ?int $navigationSort = 12;

    protected static ?string $navigationLabel = 'Provinces';

    protected static string | \UnitEnum | null $navigationGroup = 'Places';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('region_code')
                    ->label('Region')
                    ->options(PhilippineRegion::pluck('region_description', 'region_code'))
                    ->searchable()
                    ->required(),
                TextInput::make('province_description')->required()->maxLength(191),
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
                TextColumn::make('region.region_description')
                    ->label('Region')
                    ->searchable(),
                TextColumn::make('province_description')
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
            'index' => Pages\ListProvinces::route('/'),
            'create' => Pages\CreateProvince::route('/create'),
            'edit' => Pages\EditProvince::route('/{record}/edit'),
        ];
    }
}
