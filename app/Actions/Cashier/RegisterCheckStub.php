<?php

namespace App\Actions\Cashier;

use App\Models\BankAccount;
use App\Models\CheckStub;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterCheckStub
{
    public static function handle(int $bankAccountId, string $startNumber, string $endNumber): CheckStub
    {
        Gate::authorize('create', CheckStub::class);

        foreach (['start_number' => $startNumber, 'end_number' => $endNumber] as $field => $number) {
            if (! preg_match('/^\d{1,18}$/D', $number) || (int) $number < 1) {
                throw ValidationException::withMessages([$field => 'Enter a check number of up to 18 digits.']);
            }
        }

        $start = (int) $startNumber;
        $end = (int) $endNumber;

        if ($start > $end) {
            throw ValidationException::withMessages(['end_number' => 'The last check number must not be lower than the first.']);
        }

        return DB::transaction(function () use ($bankAccountId, $startNumber, $start, $end) {
            $account = BankAccount::query()->lockForUpdate()->find($bankAccountId);

            if (! $account) {
                throw ValidationException::withMessages(['bank_account_id' => 'Select a valid bank account.']);
            }

            $overlaps = $account->check_stubs()
                ->where('status', '!=', CheckStub::STATUS_VOID)
                ->where('start_number', '<=', $end)
                ->where('end_number', '>=', $start)
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'start_number' => 'This range overlaps a check range already registered for this bank account.',
                ]);
            }

            $alreadyIssued = $account->issued_payments()
                ->whereRaw("serial_number REGEXP '^[0-9]+$'")
                ->whereRaw('CAST(serial_number AS UNSIGNED) BETWEEN ? AND ?', [$start, $end])
                ->exists();

            if ($alreadyIssued) {
                throw ValidationException::withMessages([
                    'start_number' => 'This range includes a check number already issued from this bank account.',
                ]);
            }

            return $account->check_stubs()->create([
                'start_number' => $start,
                'end_number' => $end,
                'next_number' => $start,
                'number_padding' => str_starts_with($startNumber, '0') ? strlen($startNumber) : 0,
                'status' => CheckStub::STATUS_ACTIVE,
                'registered_by_id' => auth()->id(),
            ]);
        });
    }
}
