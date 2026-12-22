<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\DeletesUnusedRecords;
use App\Filament\Resources\OfficeResource\Pages;
use App\Filament\Resources\OfficeResource\RelationManagers;
use App\Models\Campus;
use App\Models\Office;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficeResource extends Resource
{
    use DeletesUnusedRecords;

    protected static ?string $model = Office::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?int $navigationSort = 4;

    protected static string | \UnitEnum | null $navigationGroup = 'Assignments';

    protected static function referenceNames(): array
    {
        return ['office_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('code')->label(__('Code'))->minLength(4)->maxLength(8)->required(),
                Select::make('campus_id')
                    ->label('Campus')
                    ->options(Campus::all()->pluck('name', 'id'))
                    ->searchable()->required(),
                Select::make('head_position_id')
                    ->label('Head Position')
                    ->relationship('head_position', 'description')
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
                TextColumn::make('id')->label('ID')->searchable(),
                TextColumn::make('name')->searchable()->limit(20)
                    ->tooltip(fn ($record) => $record->name)
                    ->sortable(),
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('campus.name')->searchable()->sortable(),
                TextColumn::make('head_position.description')->label('Head Position')->sortable(),
                TextColumn::make('head')
                    ->getStateUsing(function ($record) {
                        return $record->head_employee?->full_name;
                    }),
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
            'employee_information' => RelationManagers\EmployeeInformationRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOffices::route('/'),
            'create' => Pages\CreateOffice::route('/create'),
            'edit' => Pages\EditOffice::route('/{record}/edit'),
        ];
    }
}
