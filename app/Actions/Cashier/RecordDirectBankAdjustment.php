<?php

namespace App\Actions\Cashier;

use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\NoticeOfCashAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordDirectBankAdjustment
{
    public const ADDITION_CATEGORIES = [
        BankAccountTransaction::CATEGORY_DEPOSIT => 'Deposit',
        BankAccountTransaction::CATEGORY_FUND_TRANSFER => 'Fund Transfer',
        BankAccountTransaction::CATEGORY_ERROR_CORRECTION => 'Error Correction',
        BankAccountTransaction::CATEGORY_OTHERS => 'Others',
    ];

    public const DEDUCTION_CATEGORIES = [
        BankAccountTransaction::CATEGORY_REVERSION => 'Reversion',
        BankAccountTransaction::CATEGORY_FUND_TRANSFER => 'Fund Transfer',
        BankAccountTransaction::CATEGORY_ERROR_CORRECTION => 'Error Correction',
        BankAccountTransaction::CATEGORY_OTHERS => 'Others',
    ];

    public static function addition(
        int $bankAccountId,
        string|float|int $amount,
        string $category,
        string $transactedAt,
        ?string $remarks = null,
        ?int $noticeOfCashAllocationId = null,
    ): BankAccountTransaction {
        return self::post(BankAccountTransaction::OPERATOR_INCREASE, self::ADDITION_CATEGORIES, $bankAccountId, $amount, $category, $transactedAt, $remarks, $noticeOfCashAllocationId);
    }

    public static function deduction(
        int $bankAccountId,
        string|float|int $amount,
        string $category,
        string $transactedAt,
        ?string $remarks = null,
        ?int $noticeOfCashAllocationId = null,
    ): BankAccountTransaction {
        return self::post(BankAccountTransaction::OPERATOR_DECREASE, self::DEDUCTION_CATEGORIES, $bankAccountId, $amount, $category, $transactedAt, $remarks, $noticeOfCashAllocationId);
    }

    private static function post(
        int $operator,
        array $categories,
        int $bankAccountId,
        string|float|int $amount,
        string $category,
        string $transactedAt,
        ?string $remarks,
        ?int $noticeOfCashAllocationId,
    ): BankAccountTransaction {
        Gate::authorize('cashier.adjust');

        if (! array_key_exists($category, $categories)) {
            throw ValidationException::withMessages(['category' => 'Select a valid category.']);
        }

        return DB::transaction(function () use ($operator, $bankAccountId, $amount, $category, $transactedAt, $remarks, $noticeOfCashAllocationId) {
            $account = BankAccount::query()->lockForUpdate()->find($bankAccountId);
            $nca = null;

            if ($account?->usesNoticesOfCashAllocation()) {
                $nca = NoticeOfCashAllocation::query()->forBankAccount($account)->find($noticeOfCashAllocationId);

                if (! $nca) {
                    throw ValidationException::withMessages([
                        'notice_of_cash_allocation_id' => 'Select the Notice of Cash Allocation this adjustment belongs to.',
                    ]);
                }
            }

            $bankTransaction = PostBankAccountTransaction::handle($bankAccountId, $amount, $operator, $category, $transactedAt, $remarks);

            if ($nca) {
                PostNoticeOfCashAllocationTransaction::handle($nca->getKey(), $bankTransaction, $category);
            }

            return $bankTransaction;
        });
    }
}
