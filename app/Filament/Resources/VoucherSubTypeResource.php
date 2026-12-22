<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherSubTypeResource\Pages;
use App\Models\VoucherSubType;
use App\Models\VoucherType;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VoucherSubTypeResource extends Resource
{
    protected static ?string $model = VoucherSubType::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Sub Type';

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('voucher_type_id')
                    ->label('Type')
                    ->options(VoucherType::pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Grid::make(1)->schema([
                    Repeater::make('documents')
                        ->table([
                            TableColumn::make('Name'),
                        ])
                        ->label('Required Documents')
                        ->schema([
                            TextInput::make('name')
                                ->label('')
                                ->required(),
                        ]),
                    Repeater::make('liquidation_report_documents')
                        ->table([
                            TableColumn::make('Name'),
                        ])
                        ->label('Liquidation Report Required Documents')
                        ->schema([
                            TextInput::make('name')
                                ->label('')
                                ->required(),
                        ])
                        ->visible(fn ($context, $record) => $context == 'create' || $record->voucher_type_id == 1),
                ])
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
                TextColumn::make('voucher_type.name')
                    ->label('Type')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
            ])
            ->filters([
                SelectFilter::make('voucher_type_id')
                    ->label('Type')
                    ->multiple()
                    ->options(VoucherType::pluck('name', 'id')),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('success'),
            ])
            ->toolbarActions([
                // Tables\Actions\DeleteBulkAction::make(),
            ])
            ->reorderable('order_column');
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
            'index' => Pages\ListVoucherSubTypes::route('/'),
            'create' => Pages\CreateVoucherSubType::route('/create'),
            'edit' => Pages\EditVoucherSubType::route('/{record}/edit'),
        ];
    }
}
