<?php

    namespace App\Http\Livewire\Oic;

    use App\Http\Livewire\Offices\Traits\OfficeDashboardActions;
    use App\Jobs\SendSmsJob;
    use App\Models\DisbursementVoucher;
    use App\Models\DisbursementVoucherStep;
    use App\Models\EmployeeInformation;
    use App\Models\OicUser;
    use App\Models\User;
    use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
    use Filament\Actions\Action;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Contracts\HasActions;
    use Filament\Forms\Components\RichEditor;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Notifications\Notification;
    use Filament\Tables\Concerns\InteractsWithTable;
    use Filament\Tables\Contracts\HasTable;
    use Filament\Tables\Enums\FiltersLayout;
    use Filament\Tables\Filters\SelectFilter;
    use Filament\Tables\Table;
    use Illuminate\Support\Facades\DB;
    use Livewire\Component;

    class OicOfficeDisbursementVouchers extends Component implements HasForms, HasTable, HasActions
    {
        use InteractsWithActions;
        use InteractsWithForms, OfficeDashboardActions;
        use InteractsWithTable {
            table as baseTable;
        }

        public function isOic()
        {
            return true;
        }

        protected function getTableQuery()
        {
            return DisbursementVoucher::where('current_step_id', '>', 4000)->latest('submitted_at');
        }

        public function getTableColumns()
        {
            return [
                ...$this->officeTableColumns()
            ];
        }

        protected function getTableFilters(): array
        {
            return [
                SelectFilter::make('as')
                    ->searchable()
                    ->placeholder('Select User')
                    ->options(EmployeeInformation::whereIn('user_id', OicUser::valid()->distinct('user_id')->pluck('user_id'))->pluck('full_name', 'user_id'))
                    ->query(function ($query, $state) {
                        $query->whereRelation('current_step', 'office_group_id', '=', User::find($state)->first()?->employee_information->office->office_group_id ?? -777);
                    }),
                SelectFilter::make('for_cancellation')->options([
                    true => 'For Cancellation',
                    false => 'For Approval',
                ])->default(0)->label('Status'),
            ];
        }

        protected function getTableActions()
        {
            return [
                ...$this->commonActions(),
                ...$this->budgetOfficeActions(),
                ...$this->accountingActions(),
                ...$this->cashierActions(),
               Action::make('certify')->button()->action(function ($record) {
                   app(DisbursementVoucherWorkflowService::class)->certify($record, [
                       'is_oic' => true,
                       'actor' => auth()->user(),
                       'slot_owner_id' => $this->slotOwnerId(),
                   ]);
                   Notification::make()->title('Disbursement voucher certified.')->success()->send();
               })
                    ->visible(fn($record, $livewire) => $record->current_step_id == 13000 && $record->for_cancellation == false && !$record->certified_by_accountant && User::find($livewire->tableFilters['as']['value'])?->employee_information->position_id == User::find($livewire->tableFilters['as']['value'])?->employee_information->office->head_position_id)
                    ->requiresConfirmation(),
                Action::make('return')->button()->action(function ($record, $data) {
                    app(DisbursementVoucherWorkflowService::class)->returnToStep($record, $data['return_step_id'], $data['remarks'] ?? null, [
                        'is_oic' => true,
                        'actor' => auth()->user(),
                    ]);

                    // ========== SMS NOTIFICATION ==========
                    $record->load(['user.employee_information']);
                    $trackingNumber = $record->tracking_number;
                    $officerName = auth()->user()->employee_information->full_name ?? 'Officer';
                    $remarks = $data['remarks'] ?? 'No remarks provided';
                    $remarks = strip_tags($remarks);
                    $remarks = html_entity_decode($remarks, ENT_QUOTES, 'UTF-8');
                    $message = "Your DV with ref. no. {$trackingNumber} has been returned by {$officerName} with the following remarks: \"{$remarks}\". Please retrieve your documents immediately.";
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
                ...$this->releaseAction(),
                Action::make('Cancel')->action(function ($record) {
                    DB::beginTransaction();
                    $process_ids = DisbursementVoucherStep::where('process', 'Received by')->orWhere('process', 'Received in')->pluck('id');
                    $next_step = $process_ids->last(fn($value) => $value < EmployeeInformation::firstWhere('user_id', $this->tableFilters['as']['value'])->office->office_group->disbursement_voucher_starting_step->id);
                    $record->update([
                        'current_step_id' => $next_step,
                    ]);
                    $record->activity_logs()->create([
                        'description' => 'Cancellation approved by OIC:'.auth()->user()->employee_information->full_name,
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

        public function table(Table $table): Table
        {
            return $this->baseTable($table)
                ->filtersFormColumns(2)
                ->filtersLayout(FiltersLayout::AboveContent);
        }

        public function render()
        {
            return view('livewire.oic.oic-office-disbursement-vouchers');
        }
    }
