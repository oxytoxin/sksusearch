<?php

    namespace App\Filament\Resources;

    use App\Filament\Resources\FundClusterWFPResource\Pages;
    use App\Models\FundCluster;
    use Filament\Actions\EditAction;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\TextInput;
    use Filament\Resources\Resource;
    use Filament\Schemas\Schema;
    use Filament\Tables;
    use Filament\Tables\Columns\TextColumn;
    use Filament\Tables\Table;

    class FundClusterWFPResource extends Resource
    {
        protected static ?string $model = FundCluster::class;

        protected static ?string $modelLabel = 'Fund Clusters';

        protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-pie';

        protected static ?int $navigationSort = 28;

        protected static ?string $navigationLabel = 'Fund Clusters';

        protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

        public static function form(Schema $schema): Schema
        {
            return $schema
                ->components([
                    TextInput::make('name')->required(),
                    Select::make('fund_cluster_group_id')
                        ->relationship('fund_cluster_group', 'name')
                        ->required(),
                    TextInput::make('fund_source')->required(),
                ]);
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
                'index' => Pages\ListFundClusterWFPS::route('/'),
                'create' => Pages\CreateFundClusterWFP::route('/create'),
                'edit' => Pages\EditFundClusterWFP::route('/{record}/edit'),
            ];
        }
    }
