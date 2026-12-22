<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FundClusterResource\Pages;
use App\Models\FundCluster;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FundClusterResource extends Resource
{
    protected static ?string $model = FundCluster::class;

    protected static ?string $modelLabel = 'Fund Cluster';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?int $navigationSort = 17;

    protected static ?string $navigationLabel = 'Fund Clusters';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
                Select::make('fund_cluster_group_id')
                    ->relationship('fund_cluster_group', 'name')
                    ->required(),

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
                TextColumn::make('fund_cluster_group.name')->label('Parent Fund'),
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
            'index' => Pages\ListFundClusters::route('/'),
            'create' => Pages\CreateFundCluster::route('/create'),
            'edit' => Pages\EditFundCluster::route('/{record}/edit'),
        ];
    }
}
