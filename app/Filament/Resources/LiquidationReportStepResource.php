<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LiquidationReportStepResource\Pages;
use App\Models\LiquidationReportStep;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class LiquidationReportStepResource extends Resource
{
    protected static ?string $model = LiquidationReportStep::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 20;
    protected static string | \UnitEnum | null $navigationGroup = 'Miscellaneous';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('id')->label('ID'),
                Forms\Components\Toggle::make('enabled')
                    ->required(),
                Select::make('office_group_id')
                    ->relationship('office_group', 'name'),
                Forms\Components\TextInput::make('process')
                    ->required()
                    ->maxLength(191),
                Forms\Components\TextInput::make('recipient')
                    ->maxLength(191),
                Forms\Components\TextInput::make('sender')
                    ->maxLength(191),
                Forms\Components\TextInput::make('return_step_id')
                    ->label('Return Step ID')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('ID'),
                Tables\Columns\IconColumn::make('enabled')->boolean(),
                Tables\Columns\TextColumn::make('process'),
                Tables\Columns\TextColumn::make('recipient'),
                Tables\Columns\TextColumn::make('sender'),
                Tables\Columns\TextColumn::make('return_step_id')->label('Return Step ID'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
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
            'index' => Pages\ListLiquidationReportSteps::route('/'),
            'create' => Pages\CreateLiquidationReportStep::route('/create'),
            'edit' => Pages\EditLiquidationReportStep::route('/{record}/edit'),
        ];
    }
}
