<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\ModeOfPayments;

class SliieReport extends CashierReport
{
    protected static ?string $slug = 'sliie-report';

    protected static ?string $title = 'SLIIE Report';

    protected static ?string $navigationLabel = 'SLIIE';

    protected static ?int $navigationSort = 5;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getAdaPayments();
    }
}
