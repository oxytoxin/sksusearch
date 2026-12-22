<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\SupplyResource\Pages;
use App\Models\Supply;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SupplyResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = Supply::class;

    protected static ?string $recordTitleAttribute = 'supply_code';

    protected static ?string $modelLabel = 'Supplies';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 35;

    protected static ?string $navigationLabel = 'Items';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';

    protected static function referenceNames(): array
    {
        return ['supply_id', 'particular_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)->schema([
                    Select::make('category_item_id')
                    ->relationship('categoryItems', 'name', fn (Builder $query) => $query->activeCategoryItems())
                    ->label('Account Title')
                    ->searchable()
                    ->preload()
                    ->required(),
                    Select::make('category_item_budget_id')
                    ->relationship('categoryItemsBudget', 'name')
                    ->label('Account Title Budget')
                    ->searchable()
                    ->preload()
                    ->required(),
                    Select::make('category_group_id')
                    ->relationship('categoryGroups', 'name')
                    ->label('Category Group')
                    ->searchable()
                    ->preload()
                    ->required(),
                    TextInput::make('supply_code')->required(),
                ]),
                Grid::make(1)->schema([
                    Textarea::make('particulars')->required(),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('specifications')->required(),
                    TextInput::make('unit_cost')
                    ->reactive()
                    //   ->mask(fn (TextInput\Mask $mask) => $mask
                    //     ->numeric()
                    //     ->thousandsSeparator(','))
                      ->required(fn ($get) => $get('is_ppmp') ? true : false),
                      TextInput::make('uom')->required(),
                ]),

                  Radio::make('is_ppmp')
                  ->label('Is this PPMP?')
                  ->reactive()
                  ->options([
                      1 => 'Yes',
                      0 => 'No',
                  ])->inline()->default(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('categoryItems.budgetCategory.name')->wrap()->label('Budget Category'),
                // TextColumn::make('categoryItems.id')->label('Account Title ID')->searchable(isIndividual: true, isGlobal: false)->sortable(),
                TextColumn::make('categoryItems.name')->wrap()->label('Account Title')->searchable(),
                TextColumn::make('categoryItemsBudget.name')->wrap()->label('Account Title Budget')->searchable(),
                TextColumn::make('categoryGroups.name')->wrap()->label('Category Group')->searchable(),
                TextColumn::make('supply_code')->searchable(isIndividual: true, isGlobal: false)->sortable(),
                TextColumn::make('particulars')->wrap()->searchable(isIndividual: true, isGlobal: false)->html()->sortable(),
                //TextColumn::make('specifications')->searchable()->wrap()->sortable(),
                TextColumn::make('unit_cost')->searchable()
                ->formatStateUsing(fn ($record) => '₱ '.number_format($record->unit_cost, 2))->sortable(),
                TextColumn::make('uom')->label('UOM')->searchable()->wrap()->sortable(),
                TextColumn::make('is_ppmp')
                ->label('PPMP')
                ->formatStateUsing(fn ($record) => $record->is_ppmp === 1 ? 'Yes' : 'No')->sortable(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                ->color('success'),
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
            'index' => Pages\ListSupplies::route('/'),
            'create' => Pages\CreateSupply::route('/create'),
            'edit' => Pages\EditSupply::route('/{record}/edit'),
        ];
    }
}
