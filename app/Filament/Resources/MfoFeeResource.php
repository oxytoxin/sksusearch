<?php

    namespace App\Filament\Resources;

    use App\Filament\Resources\Concerns\DeletesUnusedRecords;
    use App\Filament\Resources\MfoFeeResource\Pages;
    use App\Models\MfoFee;
    use Filament\Actions\EditAction;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\TextInput;
    use Filament\Resources\Resource;
    use Filament\Schemas\Schema;
    use Filament\Tables;
    use Filament\Tables\Columns\TextColumn;
    use Filament\Tables\Table;

    class MfoFeeResource extends Resource
    {
        use DeletesUnusedRecords;

        protected static ?string $model = MfoFee::class;

        protected static ?string $recordTitleAttribute = 'name';

        protected static ?string $modelLabel = 'MFO Fees';

        protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

        protected static ?int $navigationSort = 31;

        protected static ?string $navigationLabel = 'MFO Fees';

        protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

        protected static function referenceNames(): array
        {
            return ['mfo_fee_id'];
        }

        public static function form(Schema $schema): Schema
        {
            return $schema
                ->components([
                    Select::make('m_f_o_s_id')
                        ->label('MFO')
                        ->relationship('mfo', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('fund_cluster_id')
                        ->label('Fund Cluster')
                        ->relationship('fundClusterWFP', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('name')->required(),
                ]);
        }

        public static function table(Table $table): Table
        {
            return $table
                ->columns([
                    TextColumn::make('mfo.name')->label('MFO')->sortable()->searchable(),
                    TextColumn::make('fundClusterWFP.name')->sortable()->label('Fund Cluster')->searchable(),
                    TextColumn::make('name')->label('Name')->sortable()->searchable(),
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
                'index' => Pages\ListMfoFees::route('/'),
                'create' => Pages\CreateMfoFee::route('/create'),
                'edit' => Pages\EditMfoFee::route('/{record}/edit'),
            ];
        }
    }
