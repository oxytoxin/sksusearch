<?php

namespace App\Http\Livewire\WFP;

use App\Models\ErrorQuery;
use App\Models\ReportedSupply;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use WireUi\Traits\Actions;

class SupplyReportList extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;
    use Actions;

    public $record;

    protected function getTableQuery()
    {
        return ReportedSupply::query()->where('user_id', Auth::id());
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('supply.particulars')->html()->wrap()->label('Particulars')->searchable(),
            Tables\Columns\TextColumn::make('supply.specifications')->wrap()->searchable(),
            Tables\Columns\TextColumn::make('errorQuery.description')->wrap()->label('Error Query')->searchable(),
            Tables\Columns\TextColumn::make('note')->html()->wrap(),
            Tables\Columns\TextColumn::make('status'),
        ];
    }

    protected function getTableActions(): array
    {
        return [
                Action::make('edit')
                ->label('Edit Query')
                ->color('warning')
                ->button()
                ->icon('heroicon-s-pencil')
                ->mountUsing(fn (Schema $schema, $record) => $schema->fill([
                    'error_query_id' => $record->error_query_id,
                    'note' => $record->note,
                ]))
                ->schema([
                    Select::make('error_query_id')
                    ->label('Error Type')
                    ->options(ErrorQuery::pluck('description', 'id')->toArray())
                    ->required(),
                    Textarea::make('note')
                    ->formatStateUsing(fn ($record) => strip_tags($record->note ?? ''))
                ])->action(function (array $data, $record): void {
                    $record->error_query_id = $data['error_query_id'];
                    $record->note = $data['note'];
                    $record->save();
                })->requiresConfirmation(),
                // ->visible(fn ($record) => $record->status === 'Pending' || $record->status === 'Request Modification'),
                Action::make('view')
                ->url(fn (ReportedSupply $record): string => route('wfp.report-supply-view-details', [$record]))
                ->label('View Details')
                ->button()
                ->icon('heroicon-o-eye')
                ->color('primary')
            ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('new_request')
            ->icon('heroicon-o-plus-circle')
            ->button()
            ->url(fn (): string => route('wfp.report-supply'))
       ];
    }

    public function render()
    {
        return view('livewire.w-f-p.supply-report-list');
    }
}
