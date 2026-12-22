<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Models\IssuedPayment;
use Illuminate\Support\Collection;

class LddapAdaSummaryReport extends AdaFormReport
{
    protected static ?string $slug = 'lddap-ada-summary-report';

    protected static ?string $title = 'LDDAP-ADA';

    protected static ?string $navigationLabel = 'LDDAP-ADA';

    protected static ?int $navigationSort = 4;

    protected function formPayments(): Collection
    {
        return $this->payments->filter->isIssued();
    }

    public function withholdingTax(IssuedPayment $payment, string $class): float
    {
        $classCarryingWholeTax = $this->paymentClasses($payment)[0];

        return $class === $classCarryingWholeTax ? (float) $payment->withholding_tax : 0.0;
    }

    public function isPriorYear(IssuedPayment $payment): bool
    {
        return preg_match('/^(20\d{2})(0[1-9]|1[0-2])-/', (string) $payment->ors_burs, $matches) === 1
            && (int) $matches[1] < $payment->issued_at->year;
    }
}
