<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\ModeOfPayments;

class AdviceOfChecksIssuedAndCancelled extends CashierReport
{
    protected static ?string $slug = 'advice-of-checks-issued-and-cancelled';

    protected static ?string $navigationLabel = 'ACIC';

    protected static ?int $navigationSort = 3;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getCheckPayments();
    }
}
