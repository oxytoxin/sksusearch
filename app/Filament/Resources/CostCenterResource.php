<?php

    namespace App\Filament\Resources;

    use App\Filament\Resources\Concerns\DeletesUnusedRecords;
    use App\Filament\Resources\CostCenterResource\Pages;
    use App\Models\CostCenter;
    use App\Models\FundCluster;
    use App\Models\MfoFee;
    use Filament\Actions\EditAction;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\TextInput;
    use Filament\Resources\Resource;
    use Filament\Schemas\Components\Grid;
    use Filament\Schemas\Schema;
    use Filament\Tables;
    use Filament\Tables\Columns\TextColumn;
    use Filament\Tables\Table;

    class CostCenterResource extends Resource
    {
        use DeletesUnusedRecords;

        protected static ?string $model = CostCenter::class;

        protected static ?string $recordTitleAttribute = 'name';

        protected static ?string $modelLabel = 'Cost Center';

        protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

        protected static ?int $navigationSort = 36;

        protected static ?string $navigationLabel = 'Cost Centers';

        protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

        protected static function referenceNames(): array
        {
            return ['cost_center_id'];
        }

        public static function form(Schema $schema): Schema
        {
            return $schema
                ->components([
                    Grid::make(3)
                        ->schema([
                            Select::make('fund_cluster_id')
                                ->label('Fund Cluster')
                                // ->relationship('fundClusterWFP', 'name')
                                ->options(fn($record) => FundCluster::orderBy('id')->pluck('name', 'id'))
                                ->reactive(),
                            Select::make('m_f_o_s_id')
                                ->label('MFO')
                                ->relationship('mfo', 'name')
                                ->reactive(),
                            Select::make('mfo_fee_id')
                                ->label('MFO Fee')
                                ->options(function ($get) {

                                    return MfoFee::where('m_f_o_s_id',
                                        $get('m_f_o_s_id'))->where('fund_cluster_id',
                                        $get('fund_cluster_id'))->pluck('name', 'id');
                                })
                                ->searchable()
                                //->relationship('mfoFee', 'name')
                                ->visible(fn($get
                                ) => $get('fund_cluster_id') != 1 || $get('fund_cluster_id') != 3),
                        ]),

                    Select::make('office_id')
                        ->searchable()
                        ->preload()
                        ->relationship('office', 'name'),
                    TextInput::make('name')
                        ->default('CC1'),
                ]);
        }

        public static function table(Table $table): Table
        {
            return $table
                ->columns([
                    TextColumn::make('id')->searchable()->sortable(),
                    TextColumn::make('name')->searchable()->sortable(),
                    TextColumn::make('office.name')->wrap()->label('Office')->searchable()->sortable(),
                    TextColumn::make('head')
                        ->getStateUsing(function ($record) {
                            return $record->office->head_employee?->full_name;
                        }),
                    TextColumn::make('mfo.name')->label('MFO')->wrap()->searchable()->sortable(),
                    TextColumn::make('fundClusterWFP.name')->label('Fund Cluster')->searchable()->sortable(),
                    TextColumn::make('mfoFee.name')->label('MFO Fee')->searchable()->sortable(),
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
                'index' => Pages\ListCostCenters::route('/'),
                'create' => Pages\CreateCostCenter::route('/create'),
                'edit' => Pages\EditCostCenter::route('/{record}/edit'),
            ];
        }
    }
