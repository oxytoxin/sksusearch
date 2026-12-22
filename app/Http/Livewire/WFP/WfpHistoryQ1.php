<?php

namespace App\Http\Livewire\WFP;

use App\Models\Wfp;
use App\Models\WpfPersonnel;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class WfpHistoryQ1 extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;
    public $cost_centers;

    public $supplementalQuarterId= null;
    protected $queryString = ['supplementalQuarterId'];

    public function mount()
    {
        $has_personnel = WpfPersonnel::where('user_id', Auth::user()->id)->orWhere('head_id', Auth::user()->id)->first();
        if($has_personnel){
            $this->cost_centers = Auth::user()->employee_information->office->cost_centers()
            ->with('wpfPersonnel', function ($query) {
                $query->where('user_id', Auth::user()->id)
                ->orWhere('head_id', Auth::user()->id);
            })->get();
        }else{
            $this->cost_centers = Auth::user()->employee_information->office->cost_centers;
        }
    }

    protected function getTableQuery()
    {
        return Wfp::query()->with(['user','costCenter.wpfPersonnel'=>function ($query) {
            $query->where('user_id', Auth::user()->id)
                ->orWhere('head_id', Auth::user()->id);
        }])->where('supplemental_quarter_id', $this->supplementalQuarterId)
        ->whereIn('cost_center_id', $this->cost_centers->pluck('id')->toArray());
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('wfpType.description')->label('WFP Period')->searchable(),
            Tables\Columns\TextColumn::make('costCenter.name')->label('Cost Center')->searchable(),
            Tables\Columns\TextColumn::make('fundClusterWfp.name')->label('Fund Cluster')->searchable(),
            Tables\Columns\TextColumn::make('costCenter.mfo.name')->label('MFO')->searchable(),
            Tables\Columns\TextColumn::make('fund_description')->searchable(),
            Tables\Columns\TextColumn::make('created_at')
            ->label('Date Created')
            ->formatStateUsing(fn ($record) => Carbon::parse($record->created_at)->format('F d, Y h:i A'))
            ->searchable()->sortable(),
            Tables\Columns\TextColumn::make('is_approved')
            ->label('Status')
            ->formatStateUsing(function ($record) {
                if($record->is_approved === 0)
                {
                    return 'Pending';
                }elseif($record->is_approved === 1)
                {
                    return 'Approved';
                }elseif($record->is_approved === 500){
                    return 'For Modification';
                }
            })->searchable(),
        ];
    }

    public function getTableActions()
    {
        return [
            ActionGroup::make([
                Action::make('view wfp')
                ->label('View WFP')
                ->button()
                ->icon('heroicon-o-eye')
                ->url(fn ($record): string => route('wfp.print-wfp', ['record' => $record, 'isSupplemental' => 1,'supplementalQuarterId'=>$this->supplementalQuarterId,'wfpType' => $record->wpf_type_id,'costCenterId' => $record->cost_center_id,
                             'is164' => !in_array($record->fund_cluster_id, [1, 3,9]),

                ]))
                ->visible(fn ($record) => $record->is_approved === 0 || $record->is_approved === 1),
                Action::make('view ppmp')
                ->label('View PPMP')
                ->button()
                ->icon('heroicon-o-eye')
                ->url(fn ($record): string => route('wfp.print-ppmp', ['record'=> $record, 'isSupplemental' => 1,'supplementalQuarterId'=>$this->supplementalQuarterId,'wfpType' => $record->wpf_type_id,'costCenterId' => $record->cost_center_id]))
                ->visible(fn ($record) => $record->is_approved === 0 || $record->is_approved === 1),
                Action::make('view pre')
                ->label('View PRE')
                ->button()
                ->icon('heroicon-o-eye')
                ->url(fn ($record): string => route('wfp.print-pre', ['record'=> $record, 'isSupplemental' => 1,'supplementalQuarterId'=>$this->supplementalQuarterId,'wfpType' => $record->wpf_type_id,'costCenterId' => $record->cost_center_id]))
                ->visible(fn ($record) => $record->is_approved === 0 || $record->is_approved === 1),
            ]),
            Action::make('continue_draft')
            ->label('Modify')
            ->color('warning')
            ->button()
            ->icon('heroicon-o-pencil')
            ->url(fn ($record): string => route('wfp.create-wfp', ['record' => $record->cost_center_id, 'wfpType' => $record->wpf_type_id, 'isEdit' => 1, 'isSupplemental' => 1,'supplementalQuarterId'=>$this->supplementalQuarterId]))
            ->visible(fn ($record) => $record->is_approved === 500),
            ViewAction::make('view_remarks')
            ->label('View Remarks')
            ->color('success')
            ->button()
            ->icon('ri-list-check-2')
            ->url(fn ($record): string => route('wfp.view-remarks', ['record' => $record]))
            ->visible(fn ($record) => $record->is_approved === 500),
            // ->modalHeading('Remarks')
            // ->modalContent(fn ($record) => view('components.wfp.remarks', [
            //     'record' => $record,
            // ])),
        ];
    }

    public function render()
    {
        return view('livewire.w-f-p.wfp-history-q1');
    }
}
