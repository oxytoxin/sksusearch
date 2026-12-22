<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Enums\BudgetCategoryType;
use App\Enums\ModeOfPayments;
use App\Models\IssuedPayment;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

abstract class AdaFormReport extends CashierReport
{
    public ?string $ada_number = null;

    /** @return Collection<int, IssuedPayment> */
    abstract protected function formPayments(): Collection;

    protected function paymentModes(): array
    {
        return ModeOfPayments::getAdaPayments();
    }

    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        return $schema->components([
            ...$schema->getComponents(),
            Select::make('ada_number')
                ->label('ADA Number')
                ->placeholder('All ADAs')
                ->options(fn () => $this->formPayments()->pluck('serial_number', 'serial_number')),
        ])->columns(5);
    }

    public function pageSize(): string
    {
        return '8.5in 13in';
    }

    /** @return Collection<int, array{number: string, class: string, payments: Collection<int, IssuedPayment>}> */
    #[Computed]
    public function adaForms(): Collection
    {
        $classes = array_column(BudgetCategoryType::cases(), 'name');

        return $this->formPayments()
            ->when($this->ada_number, fn (Collection $payments, string $number) => $payments->where('serial_number', $number))
            ->groupBy('serial_number')
            ->flatMap(fn (Collection $payments, string $number) => collect([...$classes, ''])
                ->map(fn (string $class) => [
                    'number' => $number,
                    'class' => $class,
                    'payments' => $payments->filter(fn (IssuedPayment $payment) => in_array($class, $this->paymentClasses($payment), true))->values(),
                ]))
            ->reject(fn (array $form) => $form['payments']->isEmpty())
            ->values();
    }

    public function classAmount(IssuedPayment $payment, string $class): float
    {
        $isSplitAcrossClasses = count($this->paymentClasses($payment)) > 1;

        return $isSplitAcrossClasses ? $this->classAmounts($payment)[$class] : (float) $payment->amount;
    }

    /** @return array<int, string> */
    protected function paymentClasses(IssuedPayment $payment): array
    {
        return array_keys($this->classAmounts($payment)) ?: [''];
    }
}
