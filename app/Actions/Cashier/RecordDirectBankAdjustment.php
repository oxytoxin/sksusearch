<?php

namespace App\Actions\Cashier;

use App\Models\BankAccountTransaction;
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
    ): BankAccountTransaction {
        return self::post(BankAccountTransaction::OPERATOR_INCREASE, self::ADDITION_CATEGORIES, $bankAccountId, $amount, $category, $transactedAt, $remarks);
    }

    public static function deduction(
        int $bankAccountId,
        string|float|int $amount,
        string $category,
        string $transactedAt,
        ?string $remarks = null,
    ): BankAccountTransaction {
        return self::post(BankAccountTransaction::OPERATOR_DECREASE, self::DEDUCTION_CATEGORIES, $bankAccountId, $amount, $category, $transactedAt, $remarks);
    }

    private static function post(
        int $operator,
        array $categories,
        int $bankAccountId,
        string|float|int $amount,
        string $category,
        string $transactedAt,
        ?string $remarks,
    ): BankAccountTransaction {
        Gate::authorize('cashier.adjust');

        if (! array_key_exists($category, $categories)) {
            throw ValidationException::withMessages(['category' => 'Select a valid category.']);
        }

        return PostBankAccountTransaction::handle($bankAccountId, $amount, $operator, $category, $transactedAt, $remarks);
    }
}
