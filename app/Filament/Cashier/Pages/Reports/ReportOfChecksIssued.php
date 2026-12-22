<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\ModeOfPayments;

class ReportOfChecksIssued extends CashierReport
{
    protected static ?string $slug = 'report-of-checks-issued';

    protected static ?string $navigationLabel = 'RCI';

    protected static ?int $navigationSort = 1;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getCheckPayments();
    }
}
