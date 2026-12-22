<?php

namespace App\Http\Livewire\Signatory\Motorpool;

use App\Models\RequestSchedule;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Livewire\Component;

class RequestVehicleForSignature extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;

    protected function getTableQuery()
    {
        return RequestSchedule::query()->where('status', 'Pending');
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('travel_order.tracking_code')
                ->label('Tracking Code')
                ->default('No T.O')
                ->searchable(),
            ViewColumn::make('passengers')->view('tables.columns.passengers'),
            Tables\Columns\TextColumn::make('purpose')
                ->wrap()
                ->searchable(),
            Tables\Columns\TextColumn::make('date_of_travel_from')
                ->label('Date of travel from')
                ->date()
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('date_of_travel_to')
                ->label('Date of travel to')
                ->date()
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('status')
                ->searchable(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
                Action::make('view')
                    ->icon('ri-eye-line')
                    ->url(fn ($record) => route('requisitioner.motorpool.show', ['request' => $record]), true)
                    ->openUrlInNewTab(false),
        ];
    }

    public function render()
    {
        return view('livewire.signatory.motorpool.request-vehicle-for-signature');
    }
}
