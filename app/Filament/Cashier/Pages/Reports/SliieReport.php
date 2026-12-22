<?php

namespace App\Filament\Cashier\Pages\Reports;

use Illuminate\Support\Collection;

class SliieReport extends AdaFormReport
{
    protected static ?string $slug = 'sliie-report';

    protected static ?string $title = 'SLIIE Report';

    protected static ?string $navigationLabel = 'SLIIE';

    protected static ?int $navigationSort = 5;

    protected function formPayments(): Collection
    {
        return $this->payments->merge($this->cancellations)->sortBy([['serial_number', 'asc'], ['id', 'asc']]);
    }

    public function sliieNumber(string $adaNumber): string
    {
        return preg_match('/^[^-]+-(?<month>\d{2})-(?<sequence>\d+)-(?<year>\d{4})$/', $adaNumber, $matches) === 1
            ? "{$matches['year']}-{$matches['month']}-{$matches['sequence']}"
            : '';
    }
}
