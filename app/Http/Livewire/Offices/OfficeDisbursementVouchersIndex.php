<?php

    namespace App\Http\Livewire\Offices;

    use App\Http\Livewire\Offices\Traits\OfficeDashboardActions;
    use App\Jobs\SendSmsJob;
    use App\Models\DisbursementVoucher;
    use App\Models\DisbursementVoucherStep;
    use App\Models\VoucherSubType;
    use App\Models\VoucherType;
    use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
    use Carbon\Carbon;
    use Filament\Actions\Action;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Contracts\HasActions;
    use Filament\Forms;
    use Filament\Forms\Components\RichEditor;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Notifications\Notification;
    use Filament\Schemas\Components\Grid;
    use Filament\Tables\Concerns\InteractsWithTable;
    use Filament\Tables\Contracts\HasTable;
    use Filament\Tables\Enums\FiltersLayout;
    use Filament\Tables\Filters\Filter;
    use Filament\Tables\Filters\SelectFilter;
    use Filament\Tables\Table;
    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Request;
    use Illuminate\Support\Facades\Route;
    use Livewire\Component;

    class OfficeDisbursementVouchersIndex extends Component implements HasForms, HasTable, HasActions
    {
        use InteractsWithActions;
        use InteractsWithForms, OfficeDashboardActions;
        use InteractsWithTable {
            table as baseTable;
        }

        public $tracking_num_from_scan;


        public function updated($name, $value)
        {
            if ($name == 'tracking_num_from_scan') {
                if (filter_var($value, FILTER_VALIDATE_URL)) {
                    $route = Route::getRoutes()->match(Request::create($value));
                    if ($route->getName() == 'disbursement-vouchers.show-from-trn') {
                        $value = $route->parameters['disbursement_voucher'];
                    }
                }
                $dv = DisbursementVoucher::where("tracking_number", '=', $value)->whereRelation('current_step', 'process', '=', "Forwarded to")->whereRelation('current_step', 'office_group_id', '=', auth()->user()->employee_information->office->office_group_id)->first();
                if ($dv != null) {
                    app(DisbursementVoucherWorkflowService::class)->receive($dv, auth()->user(), [
                        'is_oic' => $this->isOic(),
                    ]);
                    Notification::make()->title('Document Received')->success()->send();
                    redirect()->route('office.dashboard');
                } else {
                    Notification::make()->title('Document Not Found or Already Received')->warning()->send();
                    $this->tracking_num_from_scan = null;
                }
            }
        }

        protected function getTableQuery()
        {
            return DisbursementVoucher::whereRelation('current_step', 'office_group_id', '=', auth()->user()->employee_information->office->office_group_id)->latest('submitted_at');
        }

        protected function getTableFilters(): array
        {
            return [
                SelectFilter::make('for_cancellation')->options([
                    true => 'For Cancellation',
                    false => 'For Approval',
                ])->default(0)->label('Status'),
                SelectFilter::make('voucher_type')
                    ->label('Voucher Type')
                    ->options(fn() => VoucherType::pluck('name', 'id'))
                    ->query(fn(Builder $query, array $data): Builder => $query->when($data['value'], fn(Builder $query, $value) => $query->whereHas('voucher_subtype', fn(Builder $q) => $q->where('voucher_type_id', $value)))),
                SelectFilter::make('voucher_subtype_id')
                    ->label('Voucher Sub Type')
                    ->options(fn() => VoucherSubType::pluck('name', 'id')),
                SelectFilter::make('phase')
                    ->options([
                        'pre_audit' => 'For Pre-Audit',
                        'verification' => 'For Verification',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'], function (Builder $query, string $value) {
                            if ($value === 'pre_audit') {
                                $query->whereIn('current_step_id', [5000, 6000]);
                            } elseif ($value === 'verification') {
                                $query->whereIn('current_step_id', [10000, 11000, 12000, 13000]);
                            }
                        });
                    })
                    ->label('Phase')
                    ->visible(fn() => auth()->user()->employee_information->office->office_group_id == 2),
                SelectFilter::make('phase')
                    ->options([
                        'cheque' => 'For Cheque/ADA',
                        'receive' => 'For Receiving',
                        'forward' => 'For Forwarding'
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'], function (Builder $query, string $value) {
                            if ($value === 'cheque') {
                                $query->whereIn('current_step_id', [17000]);
                            } elseif ($value === 'receive') {
                                $query->whereIn('current_step_id', [16000]);
                            } elseif ($value === 'forward') {
                                $query->whereIn('current_step_id', [18000])->whereNotNull('cheque_number');
                            }
                        });
                    })
                    ->label('Phase')
                    ->visible(fn() => auth()->user()->employee_information->office->office_group_id == 4),
                Filter::make('created_at')
                    ->form([
                        Grid::make(2)
                            ->schema([
                                Forms\Components\DatePicker::make('from'),
                                Forms\Components\DatePicker::make('until'),
                            ])
                    ])
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if (date_create($data['from']) == date_create($data['until']) && date_create($data['from']) == date_create(now())) {
                            $indicators['from'] = 'Today';
                        } else {
                            if ($data['from'] ?? null) {
                                $indicators['from'] = 'Created from '.Carbon::parse($data['from'])->toFormattedDateString();
                            }
                            if ($data['until'] ?? null) {
                                $indicators['until'] = 'Created until '.Carbon::parse($data['until'])->toFormattedDateString();
                            }
                        }
                        return $indicators;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('submitted_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('submitted_at', '<=', $date),
                            );
                    })
            ];
        }


        public function table(Table $table): Table
        {
            return $this->baseTable($table)
                ->recordClasses(fn (DisbursementVoucher $record) => filled($record->pending_return_step_id) ? '!bg-rose-100' : '')
                ->filtersFormColumns(3)
                ->filtersLayout(FiltersLayout::AboveContent);
        }

        protected function getTableColumns()
        {
            return [
                ...$this->officeTableColumns()
            ];
        }

        protected function getTableActions()
        {
            return [
                ...$this->commonActions(),
                ...$this->budgetOfficeActions(),
                ...$this->accountingActions(),
                ...$this->cashierActions(),
                ...$this->icuVerifyAction(),
                Action::make('certify')->button()->action(function ($record) {
                    app(DisbursementVoucherWorkflowService::class)->certify($record);
                    Notification::make()->title('Disbursement voucher certified.')->success()->send();
                })
                    ->visible(fn($record) => $record->current_step_id == 13000 && $record->for_cancellation == false && !$record->certified_by_accountant && auth()->user()->employee_information->position_id == auth()->user()->employee_information->office->head_position_id && blank($record->pending_return_step_id))
                    ->requiresConfirmation(),
                ...$this->adjustmentActions(),
                ...$this->icuReturnAction(),
                ...$this->releaseAction(),
                ...$this->resolveReturnAction(),
                Action::make('return')->button()->action(function ($record, $data) {
                    app(DisbursementVoucherWorkflowService::class)->returnToStep($record, $data['return_step_id'], $data['remarks'] ?? null);

                    // ========== SMS NOTIFICATION ==========
                    $record->load(['user.employee_information']);
                    $trackingNumber = $record->tracking_number;
                    $officerName = auth()->user()->employee_information->full_name ?? 'Officer';
                    $remarks = $data['remarks'] ?? 'No remarks provided';

                    // Strip HTML tags and decode HTML entities from remarks
                    $remarks = strip_tags($remarks);
                    $remarks = html_entity_decode($remarks, ENT_QUOTES, 'UTF-8');

                    $message = "Your DV with ref. no. {$trackingNumber} has been returned by {$officerName} with the following remarks: \"{$remarks}\". Please retrieve your documents immediately.";

                    // Send to the user who requested the disbursement voucher
                    $requestedBy = $record->user;
                    if ($requestedBy && $requestedBy->employee_information && !empty($requestedBy->employee_information->contact_number)) {
                        SendSmsJob::dispatch(
                            $requestedBy->employee_information->contact_number,
                            $message,
                            'disbursement_voucher_returned',
                            $requestedBy->id,
                            auth()->id()
                        );
                    }
                    // ========== SMS NOTIFICATION END ==========

                    $this->dispatch('refresh');
                    Notification::make()->title('DV marked for return. Use "Release Document" when the hardcopy is picked up.')->success()->send();
                })
                    ->color('danger')
                    ->visible(fn($record) => $record->current_step->process != 'Forwarded to' && $record->for_cancellation == false && $record->current_step_id != 6000 && blank($record->pending_return_step_id))
                    ->schema(function () {
                        return [
                            Select::make('return_step_id')
                                ->label('Return to')
                                ->options(fn($record) => DisbursementVoucherStep::where('process', 'Forwarded to')->where('recipient', '!=', $record->current_step->recipient)->where('id', '<', $record->current_step_id)->pluck('recipient', 'id'))
                                ->required(),
                            RichEditor::make('remarks')
                                ->label('Remarks (Optional)')
                                ->fileAttachmentsDisk('remarks'),
                        ];
                    })
                    ->modalWidth('4xl')
                    ->requiresConfirmation(),
                Action::make('Cancel')->action(function ($record) {
                    DB::beginTransaction();
                    $process_ids = DisbursementVoucherStep::where('process', 'Received by')->orWhere('process', 'Received in')->pluck('id');
                    $next_step = $process_ids->last(fn($value) => $value < $record->current_step->first_step_in_group->id);
                    $record->update([
                        'current_step_id' => $next_step,
                    ]);
                    $record->activity_logs()->create([
                        'description' => 'Cancellation approved by '.auth()->user()->employee_information->full_name,
                    ]);
                    DB::commit();
                    Notification::make()->title('Disbursement voucher approved for cancellation.')->success()->send();
                    return;
                })
                    ->visible(function ($record) {
                        if (!$record) {
                            Notification::make()->title('Selected document not found in office.')->warning()->send();
                            return false;
                        }
                        return $record->for_cancellation && !$record->cancelled_at;
                    })
                    ->requiresConfirmation()
                    ->button()
                    ->color('danger'),
                ...$this->viewActions(),

            ];
        }

        public function render()
        {
            return view('livewire.offices.office-disbursement-vouchers-index');
        }
    }
