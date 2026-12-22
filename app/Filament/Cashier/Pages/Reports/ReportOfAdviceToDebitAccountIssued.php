<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\ModeOfPayments;

class ReportOfAdviceToDebitAccountIssued extends CashierReport
{
    protected static ?string $slug = 'report-of-advice-to-debit-account-issued';

    protected static ?string $navigationLabel = 'RADAI';

    protected static ?int $navigationSort = 2;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getAdaPayments();
    }
}
