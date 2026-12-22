<?php

namespace App\Http\Livewire\Offices;

use App\Models\BatchTransmittal;
use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BatchTransmittalIndex extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;

    public $tab = 'incoming';

    public function mount()
    {
        if (!in_array(auth()->user()->employee_information?->office->office_group_id, [1, 2, 3, 4, 5])) {
            abort(403);
        }
    }

    protected function getTableQuery()
    {
        $officeGroupId = auth()->user()->employee_information->office->office_group_id;

        if ($this->tab === 'incoming') {
            return BatchTransmittal::query()
                ->where(function ($q) use ($officeGroupId) {
                    $q->whereHas('items.disbursement_voucher', function ($q) use ($officeGroupId) {
                        $q->whereRelation('current_step', 'office_group_id', $officeGroupId);
                    })->orWhereHas('items.liquidation_report', function ($q) use ($officeGroupId) {
                        $q->whereRelation('current_step', 'office_group_id', $officeGroupId);
                    });
                })
                ->whereNotNull('forwarded_at')
                ->whereNull('received_at')
                ->latest('forwarded_at');
        }

        return BatchTransmittal::query()
            ->where('office_group_id', $officeGroupId)
            ->latest();
    }

    public function updatedTab()
    {
        $this->resetPage();
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('serial_number')->label('Transmittal No.')->sortable(),
            TextColumn::make('from_office_name')->label('From')->wrap(),
            TextColumn::make('to_office_name')->label('To')->wrap(),
            TextColumn::make('document_type')->label('Type')
                ->formatStateUsing(fn ($state) => $state === 'liquidation_report' ? 'Liquidation Reports' : 'Disbursement Vouchers'),
            TextColumn::make('items_count')->counts('items')->label('Items'),
            TextColumn::make('created_by_user.employee_information.full_name')->label('Created By')->wrap(),
            TextColumn::make('forwarded_at')->label('Forwarded')
                ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->format('M d, Y g:i A') : '—')
                ->sortable(),
            TextColumn::make('received_at')->label('Received')
                ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->format('M d, Y g:i A') : '—'),
            TextColumn::make('status')->label('Status')
                ->getStateUsing(function ($record) {
                    if ($record->received_at) return 'Received';
                    if ($record->forwarded_at) return 'Forwarded';
                    return 'Draft';
                }),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action::make('receive_batch')
                ->label('Receive Batch')
                ->button()
                ->color('success')
                ->icon('heroicon-o-check')
                ->visible(fn ($record) => $this->tab === 'incoming' && $record->forwarded_at && !$record->received_at)
                ->requiresConfirmation()
                ->modalHeading('Receive Batch')
                ->modalSubheading('Are you sure you want to receive all DVs in this batch?')
                ->action(function (BatchTransmittal $record) {
                    $received = 0;
                    $skipped = 0;

                    DB::transaction(function () use ($record, &$received, &$skipped) {
                        if ($record->document_type === 'liquidation_report') {
                            foreach ($record->items()->with('liquidation_report.current_step')->get() as $item) {
                                $lr = $item->liquidation_report;
                                if ($lr && $lr->current_step->process === 'Forwarded to') {
                                    $lr->update(['current_step_id' => $lr->current_step->next_step->id]);
                                    $lr->refresh();
                                    $lr->activity_logs()->create([
                                        'description' => $lr->current_step->process.' '.auth()->user()->employee_information->full_name,
                                    ]);
                                    $received++;
                                } else {
                                    $skipped++;
                                }
                            }
                        } else {
                            $workflowService = app(DisbursementVoucherWorkflowService::class);
                            foreach ($record->items()->with('disbursement_voucher.current_step')->get() as $item) {
                                $dv = $item->disbursement_voucher;
                                if ($dv && $dv->current_step->process === 'Forwarded to') {
                                    $workflowService->receive($dv, auth()->user());
                                    $received++;
                                } else {
                                    $skipped++;
                                }
                            }
                        }

                        $record->update([
                            'received_at' => now(),
                            'received_by' => auth()->id(),
                        ]);
                    });

                    $label = $record->document_type === 'liquidation_report' ? 'LR' : 'DV';
                    $msg = "Batch received. {$received} {$label}(s) received.";
                    if ($skipped > 0) {
                        $msg .= " {$skipped} {$label}(s) skipped (already received or returned).";
                    }
                    Notification::make()->title($msg)->success()->send();
                }),
            Action::make('view')
                ->url(fn ($record) => route('office.batch-transmittal.show', $record))
                ->icon('heroicon-o-eye'),
            Action::make('print')
                ->url(fn ($record) => route('office.batch-transmittal.print', $record))
                ->icon('heroicon-o-printer')
                ->openUrlInNewTab(),
        ];
    }

    public function render()
    {
        return view('livewire.offices.batch-transmittal-index');
    }
}
