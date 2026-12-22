<?php

namespace App\Http\Livewire\WFP;

use App\Models\ReportedSupply;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Livewire\Component;
use WireUi\Traits\Actions;

class ViewReportedSupply extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;
    use Actions;
    public $record;

    protected function getTableQuery()
    {
        return ReportedSupply::query();
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('user.employee_information.full_name')->html()->wrap()->label('Reported By')->searchable(),
            Tables\Columns\TextColumn::make('supply.particulars')->html()->wrap()->label('Particulars')->searchable(),
            Tables\Columns\TextColumn::make('supply.specifications')->searchable(),
            Tables\Columns\TextColumn::make('errorQuery.description')->label('Error Query')->searchable(),
            Tables\Columns\TextColumn::make('note')->html()->wrap(),
            Tables\Columns\TextColumn::make('status'),
        ];
    }

    protected function getTableActions(): array
    {
        return [
                Action::make('view')
                ->url(fn (ReportedSupply $record): string => route('wfp.report-supply-view-details', [$record]))
                ->label('View Details')
                ->button()
                ->icon('heroicon-o-eye')
                ->color('primary')
            ];
    }

    public function render()
    {
        return view('livewire.w-f-p.view-reported-supply');
    }
}
