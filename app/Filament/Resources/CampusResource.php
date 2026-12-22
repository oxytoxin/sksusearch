<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\CampusResource\Pages;
use App\Models\Campus;
use App\Models\EmployeeInformation;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CampusResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = Campus::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 5;

    protected static string | \UnitEnum | null $navigationGroup = 'Assignments';


    protected static function referenceNames(): array
    {
        return ['campus_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('campus_code')->label(__('Code'))->minLength(4)->maxLength(6)->required(),
                TextInput::make('address')->required(),
                TextInput::make('telephone')->tel(),
                TextInput::make('email')->email(),
                Select::make('admin_user_id')
                    ->label('Admin')
                    ->options(EmployeeInformation::pluck('full_name', 'id'))
                    ->searchable()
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
                TextColumn::make('address')->searchable()->sortable()->limit(20)
                    ->tooltip(fn ($record): string => "{$record->address}"),
                TextColumn::make('campus_code')->searchable()->sortable(),
                TextColumn::make('admin.name')->default('Not Added')->searchable()->sortable(),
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
            'index' => Pages\ListCampuses::route('/'),
            'create' => Pages\CreateCampus::route('/create'),
            'edit' => Pages\EditCampus::route('/{record}/edit'),
        ];
    }
}
