<?php

namespace App\Http\Livewire\WFP;

use App\Models\WpfType as WFPTypesModel;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Livewire\Component;

class WFPTypes extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;

    protected function getTableQuery()
    {
        return WFPTypesModel::query();
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('type')
            ->label('Period')
            ->formatStateUsing(fn ($state) => ucfirst($state))
            ->wrap()
            ->searchable(),
            Tables\Columns\TextColumn::make('description')
            ->wrap()
            ->searchable(),
            Tables\Columns\TextColumn::make('created_at')
            ->formatStateUsing(fn ($state) => Carbon::parse($state)->format('F d, Y'))
        ];
    }
    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('create_new')
            ->icon('ri-folder-add-line')
            ->label('Create New WFP Period')
            ->button()
            ->schema([
                Select::make('type')
                ->label('Period')
                ->options([
                    'quarterly' => 'Quarterly',
                    'yearly' => 'Yearly',
                ])->required(),
                Textarea::make('description')
                ->required()

            ])->action(function ($data) {
                WFPTypesModel::create([
                    'type' => $data['type'],
                    'description' => $data['description']
                ]);

                Notification::make()->title('Operation Success')->body('WFP Period Successfully Added')->success()->send();
            })
        ];
    }

    public function render()
    {
        return view('livewire.w-f-p.w-f-p-types');
    }
}
