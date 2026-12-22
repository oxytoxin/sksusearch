<?php

namespace App\Filament\Resources\OfficeResource\RelationManagers;

use App\Filament\Resources\EmployeeInformationResource;
use App\Models\EmployeeInformation;
use App\Models\Position;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EmployeeInformationRelationManager extends RelationManager
{
    protected static string $relationship = 'employee_information';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('position_id')
                    ->label('Position')
                    ->relationship('position', 'description')
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Employees Under This Office')
            ->recordTitleAttribute('full_name')
            ->recordUrl(fn (Model $record): string => EmployeeInformationResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('full_name')->label('Name')->searchable(),
                TextColumn::make('position.description')->label('Position'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('assign')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('employee_information_id')
                                    ->label('Employee')
                                    ->options(EmployeeInformation::pluck('full_name', 'id'))
                                    ->searchable()
                                    ->required(),
                                Select::make('position_id')
                                    ->options(Position::pluck('description', 'id'))
                                    ->label('Position')
                                    ->required()
                            ])
                    ])
                    ->action(function ($data, $livewire) {
                        $office = $livewire->getOwnerRecord();
                        EmployeeInformation::where('id', $data['employee_information_id'])
                            ->update([
                                'position_id' => $data['position_id'],
                                'office_id' => $office->id
                            ]);
                        Notification::make()
                            ->title('Employee Assigned.')
                            ->success()
                            ->send();
                    })
                    ->button()
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->label('Unassign')
                    ->modalHeading('Unassign Employee')
                    ->modalDescription('Are you sure you want to unassign this employee?')
                    ->action(function ($record) {
                        $record->update([
                            'position_id' => null,
                            'office_id' => null
                        ]);
                        Notification::make()
                            ->title('Employee Unassigned.')
                            ->success()
                            ->send();
                    })
            ])
            ->toolbarActions([]);
    }
}
