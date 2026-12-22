<?php

namespace App\Forms;

use App\Enums\ModeOfPayments;
use App\Models\BankAccount;
use App\Models\DisbursementVoucher;
use App\Models\Mop;
use App\Models\NoticeOfCashAllocation;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ChequeAdaFields
{
    /**
     * @param  Closure(): ?DisbursementVoucher  $voucher
     */
    public static function make(Closure $voucher): array
    {
        $fundClusterGroupId = fn () => $voucher()?->fund_cluster?->fund_cluster_group_id;
        $requiresNca = function () use ($voucher): bool {
            $fundCluster = $voucher()?->fund_cluster;

            return in_array('101', [$fundCluster?->name, $fundCluster?->fund_cluster_group?->name], true);
        };

        $isAda = fn ($get): bool => in_array((int) $get('mop_id'), ModeOfPayments::getAdaPayments(), true);

        return [
            Select::make('mop_id')
                ->label('Mode of Payment')
                ->options(fn () => Mop::whereKey([...ModeOfPayments::getCheckPayments(), ...ModeOfPayments::getAdaPayments()])->pluck('name', 'id'))
                ->required()
                ->live(),
            TextInput::make('cheque_number')
                ->label('ADA Number')
                ->placeholder('101-01-001-'.today()->year)
                ->helperText('Vouchers paid under the same ADA share one number.')
                ->maxLength(191)
                ->visible($isAda)
                ->required($isAda),
            TextInput::make('payee_bank_account')
                ->label("Payee's Bank Account")
                ->placeholder('LBP - 2457078016')
                ->maxLength(191)
                ->visible($isAda),
            TextInput::make('withholding_tax')
                ->numeric()
                ->prefix('₱')
                ->minValue(0)
                ->rule('decimal:0,2')
                ->helperText('Printed on the LDDAP-ADA. The amount paid does not change.')
                ->visible($isAda),
            Select::make('bank_account_id')
                ->label('Bank Account')
                ->options(function () use ($fundClusterGroupId) {
                    if (blank($fundClusterGroupId())) {
                        return [];
                    }

                    return BankAccount::query()
                        ->with('bank')
                        ->whereHas('fund_cluster_groups', fn ($query) => $query->whereKey($fundClusterGroupId()))
                        ->get()
                        ->mapWithKeys(fn ($account) => [
                            $account->getKey() => trim(($account->bank?->name ? $account->bank->name.' - ' : '').$account->number),
                        ]);
                })
                ->required()
                ->reactive()
                ->afterStateUpdated(fn (callable $set) => $set('notice_of_cash_allocation_id', null)),
            Select::make('notice_of_cash_allocation_id')
                ->label('Notice of Cash Allocation')
                ->options(function ($get) use ($fundClusterGroupId) {
                    if (blank($fundClusterGroupId()) || blank($get('bank_account_id'))) {
                        return [];
                    }

                    return NoticeOfCashAllocation::query()
                        ->eligibleForBankAccount((int) $get('bank_account_id'))
                        ->where('fund_cluster_group_id', $fundClusterGroupId())
                        ->where(fn ($query) => $query->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
                        ->orderBy('number')
                        ->pluck('number', 'id');
                })
                ->visible($requiresNca)
                ->required($requiresNca),
        ];
    }
}
