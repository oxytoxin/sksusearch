<?php

namespace App\Actions\Cashier;

use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostBankAccountTransaction
{
    public static function handle(
        int $bankAccountId,
        string|float|int $amount,
        int $operator,
        string $category,
        string $transactedAt,
        ?string $remarks = null,
        ?Model $source = null,
    ): BankAccountTransaction {
        $cents = self::positiveCents($amount);
        $date = self::ledgerDate($transactedAt);

        return DB::transaction(function () use ($bankAccountId, $cents, $operator, $category, $date, $remarks, $source) {
            $account = BankAccount::query()->lockForUpdate()->find($bankAccountId);

            if (! $account) {
                throw ValidationException::withMessages(['bank_account_id' => 'Select a valid bank account.']);
            }

            $balance = self::toCents($account->balance) + $cents * $operator;

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    'bank_account_id' => 'The selected bank account has insufficient balance.',
                ]);
            }

            $account->update(['balance' => self::toDecimal($balance)]);

            return $account->transactions()->create([
                'transacted_at' => $date,
                'amount' => self::toDecimal($cents),
                'operator' => $operator,
                'category' => $category,
                'remarks' => $remarks,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'resulting_balance' => self::toDecimal($balance),
                'posted_by_id' => auth()->id(),
            ]);
        });
    }

    public static function toCents(string|float|int|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function toDecimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function positiveCents(string|float|int $amount): int
    {
        $cents = self::toCents($amount);

        if ($cents <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount must be greater than zero.']);
        }

        return $cents;
    }

    private static function ledgerDate(string $transactedAt): string
    {
        $date = CarbonImmutable::parse($transactedAt)->toDateString();
        $opening = BankAccountTransaction::cashierOpeningDate();

        if (! $opening || $date < $opening || $date > today()->toDateString()) {
            throw ValidationException::withMessages([
                'transacted_at' => 'The date must be between the certified opening date and today.',
            ]);
        }

        return $date;
    }
}
