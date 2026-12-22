<?php

    namespace App\Http\Livewire\WFP;

    use App\Models\CostCenter;
    use App\Models\FundCluster;
    use App\Models\User;
    use App\Models\WpfPersonnel;
    use App\Models\WpfType;
    use Filament\Actions\Action;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Contracts\HasActions;
    use Filament\Forms;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Tables;
    use Filament\Tables\Concerns\InteractsWithTable;
    use Filament\Tables\Contracts\HasTable;
    use Filament\Tables\Enums\FiltersLayout;
    use Filament\Tables\Filters\Filter;
    use Filament\Tables\Filters\SelectFilter;
    use Filament\Tables\Table;
    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Support\Facades\Auth;
    use Livewire\Component;

    class SelectWfpType extends Component implements HasForms, HasTable, HasActions
    {
        use InteractsWithActions;
        use InteractsWithForms;
        use InteractsWithTable {
            table as baseTable;
        }

        public $types;
        public $user_wfp_id;
        public $head_id;
        public $wfp;
        public $cost_centers;
        public $cost_center_id;
        public $office_id;
        public $total_amount;
        public $wfp_type;
        public $fund_cluster;
        public $data = [
            'wfp_type' => 1
        ];

        public function mount()
        {
            $this->fund_cluster = 1;

            $this->wfp_type = WpfType::all()->count();
            // $has_personnel = WpfPersonnel::where('user_id', Auth::user()->id)->orWhere('head_id',
            //     Auth::user()->id)->first();
            $designatedCostCentersId = WpfPersonnel::where('user_id', Auth::user()->id)->orWhere('head_id',
                Auth::user()->id)->get()->pluck('cost_center_id')->toArray();

             $mergedCostCenterIds = [];
            $mergedCostCenterIds = array_merge($mergedCostCenterIds, $designatedCostCentersId);

            $this->cost_centers = Auth::user()->employee_information->office->cost_centers;

            if(!empty($this->cost_centers)) {
                $mergedCostCenterIds = array_merge($mergedCostCenterIds, $this->cost_centers->pluck('id')->toArray());
            }



            $this->types = FundCluster::whereHas('costCenters', function ($query) {
                $query->where('office_id', $this->office_id)->whereHas('fundAllocations', function ($query) {
                    $query->where('wpf_type_id', $this->user_wfp_id);
                });
            })->get();

        }

        protected function getTableQuery()
        {
            return CostCenter::query()->with(['fundAllocations'])
                ->whereIn('id', $this->cost_centers->pluck('id')->toArray())
                ->where('fund_cluster_id', $this->fund_cluster);
        }

        protected function getTableColumns()
        {
            return [
                Tables\Columns\TextColumn::make('name')
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('office.name')
                    ->wrap()->label('Office')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('head')
                    ->getStateUsing(function ($record) {
                        return $record->office->head_employee?->full_name;
                    }),
                Tables\Columns\TextColumn::make('mfo.name')->label('MFO')
                    ->wrap()->searchable()->sortable(),
                Tables\Columns\TextColumn::make('fundClusterWFP.name')
                    ->label('Fund Cluster')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('mfoFee.name')
                    ->label('MFO Fee')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('fundAllocations.wpf_type_id')
                    ->getStateUsing(function ($record) {
                        return $record->fundAllocations->where('wpf_type_id',
                            $this->data['wfp_type'])->first()->wpfType->description;
                    })
                    ->label('WFP Period'),
                Tables\Columns\TextColumn::make('fundAllocations.amount')
                    ->label('Amount')
                    ->formatStateUsing(function ($record) {
                        if (in_array($record->fundClusterWFP->id, [1, 3, 9])) {
                            $sum = $record->fundAllocations->where('cost_center_id', $record->id)->where('wpf_type_id',
                                $this->data['wfp_type'])->sum('initial_amount');
                            return '₱ '.number_format($sum, 2);
                        } else {
                            return '₱ '.number_format($record->fundAllocations->where('cost_center_id',
                                    $record->id)->where('wpf_type_id', $this->data['wfp_type'])->sum('initial_amount'),
                                    2);
                        }
                    }),
            ];
        }

        protected function getTableActions(): array
        {
            return [
                Action::make('create_wfp')
                    ->label('Create WFP')
                    ->button()
                    ->icon('heroicon-o-plus')
                    ->url(fn($record): string => route('wfp.create-wfp', [
                        'record' => $record, 'wfpType' => $this->data['wfp_type'], 'isEdit' => 0, 'isSupplemental' => 0
                    ]))
                    ->visible(fn($record) => !$record->fundAllocations->where('wpf_type_id',
                        $this->data['wfp_type'])->first()->fundDrafts()->exists()),
                Action::make('continue_draft')
                    ->label('Continue Draft')
                    ->color('warning')
                    ->button()
                    ->icon('heroicon-o-pencil')
                    ->url(fn($record): string => route('wfp.create-wfp', [
                        'record' => $record, 'wfpType' => $this->data['wfp_type'], 'isEdit' => 0, 'isSupplemental' => 0
                    ]))
                    ->visible(fn($record) => $record->fundAllocations->where('wpf_type_id',
                        $this->data['wfp_type'])->first()->fundDrafts()->exists()),
            ];
        }

        public function table(Table $table): Table
        {
            return $this->baseTable($table)
                ->filtersLayout(FiltersLayout::AboveContent);
        }

        protected function getTableFilters(): array
        {
            return [
                Filter::make('wfp_type')
                    ->form([
                        Forms\Components\Select::make('wfp_type')
                            ->options(WpfType::all()->pluck('description', 'id')->toArray())->default(1)
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $this->data = $data;
                        return $query->whereDoesntHave('wfp', function ($query) use ($data) {
                            $query->where('wpf_type_id', $data['wfp_type']);
                        })->whereHas('fundAllocations', function ($query) use ($data) {
                            $query->where('wpf_type_id', $data['wfp_type'])->where('is_supplemental',0);
                        });
                    }),
                SelectFilter::make('mfo')
                    ->label('MFO')
                    ->relationship('mfo', 'name')
            ];
        }

        public function filter($id)
        {
            $this->fund_cluster = $id;
            session(['fund_cluster3' => $id]);
        }


        public function render()
        {
            return view('livewire.w-f-p.select-wfp-type');
        }
    }
