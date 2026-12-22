<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherTypeResource\Pages;
use App\Filament\Resources\VoucherTypeResource\RelationManagers\VoucherSubtypesRelationManager;
use App\Models\VoucherCategory;
use App\Models\VoucherType;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VoucherTypeResource extends Resource
{
    protected static ?string $model = VoucherType::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Type';

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';


    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('voucher_category_id')
                    ->label('Category')
                    ->options(VoucherCategory::pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('name')->required(),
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
                TextColumn::make('voucher_category.name')
                    ->label('Category')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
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
            ])
            ->reorderable('order_column')
            ->paginatedWhileReordering()
            ->defaultSort('order_column');
    }

    public static function getRelations(): array
    {
        return [
            VoucherSubtypesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVoucherTypes::route('/'),
            'create' => Pages\CreateVoucherType::route('/create'),
            'edit' => Pages\EditVoucherType::route('/{record}/edit'),
        ];
    }
}
