<?php

namespace App\Actions\Cashier;

use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterNoticeOfCashAllocation
{
    public static function handle(
        string $number,
        string|float|int $amount,
        string $allocatedAt,
        string $expiryDate,
        int $bankAccountId,
        ?string $description = null,
    ): NoticeOfCashAllocation {
        Gate::authorize('create', NoticeOfCashAllocation::class);

        $number = trim($number);

        if ($expiryDate < $allocatedAt) {
            throw ValidationException::withMessages(['expiry_date' => 'The expiry date must not be earlier than the NCA date.']);
        }

        return DB::transaction(function () use ($number, $amount, $allocatedAt, $expiryDate, $bankAccountId, $description) {
            $account = BankAccount::query()->lockForUpdate()->find($bankAccountId);
            $fund101 = $account?->fund_cluster_groups()->where('name', '101')->first();

            if (! $fund101) {
                throw ValidationException::withMessages([
                    'bank_account_id' => 'An NCA can only be registered for a Fund 101 bank account.',
                ]);
            }

            if ($account->notice_of_cash_allocations()->where('number', $number)->exists()) {
                throw ValidationException::withMessages([
                    'number' => 'This NCA is already registered for this bank account.',
                ]);
            }

            $nca = $account->notice_of_cash_allocations()->create([
                'number' => $number,
                'description' => $description,
                'allocated_amount' => PostBankAccountTransaction::toDecimal(PostBankAccountTransaction::positiveCents($amount)),
                'remaining_amount' => 0,
                'fund_cluster_group_id' => $fund101->getKey(),
                'status' => NoticeOfCashAllocation::STATUS_ACTIVE,
                'allocated_at' => $allocatedAt,
                'expiry_date' => $expiryDate,
                'posted_at' => now(),
                'posted_by_id' => auth()->id(),
            ]);

            $bankTransaction = PostBankAccountTransaction::handle(
                bankAccountId: $account->getKey(),
                amount: $amount,
                operator: BankAccountTransaction::OPERATOR_INCREASE,
                category: BankAccountTransaction::CATEGORY_NCA_ALLOCATION,
                transactedAt: $allocatedAt,
                remarks: $description,
                source: $nca,
            );

            PostNoticeOfCashAllocationTransaction::handle($nca->getKey(), $bankTransaction, NoticeOfCashAllocationTransaction::TYPE_ALLOCATION);

            return $nca->refresh();
        });
    }
}
