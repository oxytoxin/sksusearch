<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\ModeOfPayments;
use App\Models\IssuedPayment;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class LddapAdaSummaryReport extends CashierReport
{
    protected static ?string $slug = 'lddap-ada-summary-report';

    protected static ?string $title = 'LDDAP-ADA Summary Report';

    protected static ?string $navigationLabel = 'LDDAP-ADA';

    protected static ?int $navigationSort = 4;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getAdaPayments();
    }

    #[Computed]
    public function activePayments(): Collection
    {
        return $this->payments->filter->isIssued();
    }

    public function isPriorYear(IssuedPayment $payment): bool
    {
        return preg_match('/^(20\d{2})(0[1-9]|1[0-2])-/', (string) $payment->ors_burs, $matches) === 1
            && (int) $matches[1] < $payment->issued_at->year;
    }
}
