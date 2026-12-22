<?php

namespace App\Http\Livewire\PettyCashVouchers;

use App\Models\DisbursementVoucher;
use App\Models\PettyCashFundRecord;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PettyCashFundReplenish extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;

    public $disbursement_voucher_id;

    public $petty_cash_fund;

    protected function replenishmentRecords(): Builder
    {
        return PettyCashFundRecord::query()
            ->whereMorphedTo('recordable', DisbursementVoucher::class)
            ->where('type', PettyCashFundRecord::REPLENISHMENT)
            ->where('petty_cash_fund_id', $this->petty_cash_fund->id);
    }

    protected function getTableQuery(): Builder|Relation
    {
        return $this->replenishmentRecords()->latest();
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('recordable.tracking_number')->searchable()->label('Tracking Number'),
            TextColumn::make('recordable.total_amount')->label('Amount Replenished')->formatStateUsing(fn ($state) => 'P'.number_format($state, 2)),
            TextColumn::make('created_at')->label('Date')->dateTime('h:i A M d, Y'),
        ];
    }

    private function eligibleVouchers(): Builder
    {
        return DisbursementVoucher::query()
            ->whereUserId(auth()->id())
            ->where('cheque_number', '<>', '')
            ->whereNull('cancelled_at')
            ->whereVoucherSubtypeId(69);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make([
                Placeholder::make('dv')->content(function ($get) {
                    $dv = $this->eligibleVouchers()->find($get('disbursement_voucher_id'));

                    return $dv ? view('livewire.petty-cash-vouchers.views.pcf-replenish-dv-details', compact('dv')) : null;
                })->disableLabel(),
            ])->visible(fn ($get) => $get('disbursement_voucher_id')),
            Select::make('disbursement_voucher_id')->options(
                $this->eligibleVouchers()
                    ->whereNotIn('id', $this->replenishmentRecords()->select('recordable_id'))
                    ->pluck('tracking_number', 'id'),
            )->required()->searchable()->reactive()->label('Disbursement Voucher'),
        ];
    }

    public function replenish()
    {
        $this->form->validate();
        $replenished = DB::transaction(function () {
            $fund = auth()->user()->petty_cash_fund()->lockForUpdate()->findOrFail($this->petty_cash_fund->id);
            $dv = $this->eligibleVouchers()
                ->whereKey($this->disbursement_voucher_id)
                ->lockForUpdate()
                ->first();

            if (! $dv || $this->replenishmentRecords()->where('recordable_id', $dv->id)->exists() || $dv->disbursement_voucher_particulars->isEmpty()) {
                return false;
            }

            $balance = $fund->latest_petty_cash_fund_record?->running_balance ?? '0.00';
            foreach ($dv->disbursement_voucher_particulars as $particular) {
                $balance = bcadd($balance, $particular->amount, 2);
                $dv->petty_cash_fund_records()->create([
                    'type' => PettyCashFundRecord::REPLENISHMENT,
                    'nature_of_payment' => $particular->purpose,
                    'amount' => $particular->amount,
                    'petty_cash_fund_id' => $this->petty_cash_fund->id,
                    'running_balance' => $balance,
                ]);
            }

            return true;
        });

        if (! $replenished) {
            Notification::make()->title('Disbursement voucher is unavailable or already used.')->danger()->send();

            return;
        }

        Notification::make()->title('Petty Cash Fund Replenished')->success()->send();
        redirect()->route('pcv.index');
    }

    public function mount()
    {
        $this->petty_cash_fund = auth()->user()->petty_cash_fund;
        if (! $this->petty_cash_fund) {
            abort(403, 'No petty cash fund found for your campus.');
        }
    }

    public function render()
    {
        return view('livewire.petty-cash-vouchers.petty-cash-fund-replenish');
    }
}
