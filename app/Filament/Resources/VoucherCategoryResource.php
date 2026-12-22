<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherCategoryResource\Pages;
use App\Models\VoucherCategory;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VoucherCategoryResource extends Resource
{
    protected static ?string $model = VoucherCategory::class;

    protected static ?string $modelLabel = 'Voucher Categories';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-folder';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Category';

    protected static string | \UnitEnum | null $navigationGroup = 'Vouchers';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
            'index' => Pages\ListVoucherCategories::route('/'),
            'create' => Pages\CreateVoucherCategory::route('/create'),
            'edit' => Pages\EditVoucherCategory::route('/{record}/edit'),
        ];
    }
}
