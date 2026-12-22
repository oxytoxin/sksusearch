<?php

namespace App\Actions\Cashier;

use App\Models\BankAccountTransaction;
use App\Models\IssuedPayment;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostNoticeOfCashAllocationTransaction
{
    public static function handle(
        int $noticeOfCashAllocationId,
        BankAccountTransaction $bankTransaction,
        string $type,
        ?IssuedPayment $issuedPayment = null,
    ): NoticeOfCashAllocationTransaction {
        return DB::transaction(function () use ($noticeOfCashAllocationId, $bankTransaction, $type, $issuedPayment) {
            $nca = NoticeOfCashAllocation::query()->lockForUpdate()->findOrFail($noticeOfCashAllocationId);
            $remaining = PostBankAccountTransaction::toCents($nca->remaining_amount)
                + PostBankAccountTransaction::toCents($bankTransaction->amount) * $bankTransaction->operator;

            if ($remaining < 0) {
                throw ValidationException::withMessages([
                    'notice_of_cash_allocation_id' => 'The selected Notice of Cash Allocation has insufficient balance.',
                ]);
            }

            $status = match (true) {
                $remaining === 0 => NoticeOfCashAllocation::STATUS_EXHAUSTED,
                $nca->status === NoticeOfCashAllocation::STATUS_EXHAUSTED => NoticeOfCashAllocation::STATUS_ACTIVE,
                default => $nca->status,
            };

            $nca->update([
                'remaining_amount' => PostBankAccountTransaction::toDecimal($remaining),
                'status' => $status,
            ]);

            return $nca->transactions()->create([
                'bank_account_transaction_id' => $bankTransaction->getKey(),
                'issued_payment_id' => $issuedPayment?->getKey(),
                'transacted_at' => $bankTransaction->transacted_at,
                'type' => $type,
                'amount' => $bankTransaction->amount,
                'operator' => $bankTransaction->operator,
                'resulting_balance' => PostBankAccountTransaction::toDecimal($remaining),
                'remarks' => $bankTransaction->remarks,
                'posted_by_id' => $bankTransaction->posted_by_id,
            ]);
        });
    }
}
