<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BondResource\Pages;
use App\Models\Bond;
use App\Models\EmployeeInformation;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BondResource extends Resource
{
    protected static ?string $model = Bond::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Bonds';

    protected static ?int $navigationSort = 8;

    protected static string | \UnitEnum | null $navigationGroup = 'Employees';


    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                ->schema([
                    Select::make('employee')
                    ->label('Employee')
                    ->options(EmployeeInformation::where('bond_id', null)->pluck('full_name', 'id'))
                    ->helperText('Employees without bond are shown here')
                    ->searchable()->required(),
                TextInput::make('bond_certificate_number')
                ->label('Bond Certificate Number')
                ->required(),

                TextInput::make('amount')
                    ->label('Bond')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->type('text')
                    ->minValue(1)
                    ->maxValue(99999999)
                    ->rule('decimal:0,2')
                    ->helperText('Set amount of bond here')
                    ->required(),
                    ]),
                Grid::make(2)
                    ->schema([
                        DatePicker::make('validity_date_from')->required(),
                        DatePicker::make('validity_date_to')->required(),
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
                TextColumn::make('employee_information.full_name')
                    ->label('Employee')->searchable()->sortable(),
                TextColumn::make('bond_certificate_number')->label('Certificate Number')->searchable()->sortable(),
                TextColumn::make('amount')->label('Bond')->searchable()->sortable(),
                TextColumn::make('validity_date_from')->label('From')->searchable()->sortable()->date(),
                TextColumn::make('validity_date_to')->label('To')->searchable()->sortable()->date(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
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
            'index' => Pages\ListBonds::route('/'),
            'create' => Pages\CreateBond::route('/create'),
            'edit' => Pages\EditBond::route('/{record}/edit'),
        ];
    }
}
