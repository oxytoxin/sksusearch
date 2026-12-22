<?php

namespace App\Filament\Resources\EmployeeInformationResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DesignationsRelationManager extends RelationManager
{
    protected static string $relationship = 'designations';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campus_id')
                    ->label('Campus')
                    ->relationship('campus', 'name')
                    ->preload()
                    ->reactive()
                    ->afterStateUpdated(fn($set) => $set('office_id', null))
                    ->searchable()
                    ->required(),
                Select::make('office_id')
                    ->label('Office')
                    ->relationship('office', 'name', fn($get, $query) => $query->where('campus_id', $get('campus_id')))
                    ->preload()
                    ->searchable()
                    ->required(),
                Select::make('position_id')
                    ->label('Position')
                    ->relationship('position', 'description')
                    ->preload()
                    ->searchable()
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('campus.name')
                    ->label('Campus'),
                TextColumn::make('office.name')
                    ->label('Office'),
                TextColumn::make('position.description')
                    ->label('Position'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
