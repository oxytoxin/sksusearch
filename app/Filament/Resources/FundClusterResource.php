<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\FundClusterResource\Pages;
use App\Filament\Resources\FundClusterResource\RelationManagers\BankAccountsRelationManager;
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
    use DeletesUnusedRecords;

    protected static ?string $model = FundCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Fund Cluster';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?int $navigationSort = 17;

    protected static ?string $navigationLabel = 'Fund Clusters';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    protected static function referenceNames(): array
    {
        return ['fund_cluster_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(191),
                TextInput::make('fund_source')->required()->maxLength(191),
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
                TextColumn::make('fund_source')->searchable()->sortable(),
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
            BankAccountsRelationManager::class,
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
