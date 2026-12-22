<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Models\BankAccount;
use App\Models\FundCluster;
use App\Models\IssuedPayment;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

abstract class CashierReport extends Page
{
    protected string $view = 'filament.cashier.reports.report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Reports';

    public ?int $fund_cluster_id = null;

    public ?int $bank_account_id = null;

    public ?string $from = null;

    public ?string $to = null;

    /** @return array<int> */
    abstract protected function paymentModes(): array;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('cashier.report') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('fund_cluster_id')
                ->label('Fund Cluster')
                ->options(fn () => FundCluster::orderBy('position')->pluck('name', 'id'))
                ->default(fn () => FundCluster::value('id'))
                ->selectablePlaceholder(false)
                ->afterStateUpdated(fn (callable $set) => $set('bank_account_id', null)),
            Select::make('bank_account_id')
                ->label('Bank Account')
                ->placeholder('All accounts')
                ->options(fn (Get $get) => BankAccount::with('bank')
                    ->whereHas('fund_cluster_groups.fund_clusters', fn (Builder $query) => $query->whereKey($get('fund_cluster_id')))
                    ->get()
                    ->mapWithKeys(fn (BankAccount $account) => [$account->id => $this->accountLabel($account)])),
            DatePicker::make('from')
                ->required()
                ->default(today()->startOfMonth()->toDateString()),
            DatePicker::make('to')
                ->required()
                ->default(today()->endOfMonth()->toDateString()),
        ])
            ->columns(4)
            ->live();
    }

    #[Computed]
    public function payments(): Collection
    {
        return $this->paymentQuery()
            ->whereBetween('issued_at', [$this->from, $this->to])
            ->get();
    }

    #[Computed]
    public function cancellations(): Collection
    {
        return $this->paymentQuery()
            ->whereBetween('cancelled_at', [$this->from, $this->to ? "$this->to 23:59:59" : null])
            ->get();
    }

    #[Computed]
    public function fundClusterName(): ?string
    {
        return FundCluster::find($this->fund_cluster_id)?->name;
    }

    #[Computed]
    public function accountLabels(): string
    {
        $accounts = $this->bank_account_id
            ? BankAccount::with('bank')->whereKey($this->bank_account_id)->get()
            : $this->payments->merge($this->cancellations)->pluck('bank_account')->unique('id');

        return $accounts->map(fn (BankAccount $account) => $this->accountLabel($account))->join(', ');
    }

    #[Computed]
    public function unallocatedSerials(): string
    {
        return $this->payments->merge($this->cancellations)
            ->unique('id')
            ->reject(fn (IssuedPayment $payment) => round(array_sum($this->classAmounts($payment)) - (float) $payment->amount, 2) === 0.0)
            ->pluck('serial_number')
            ->join(', ');
    }

    /** @return array<string, float> */
    public function classAmounts(IssuedPayment $payment): array
    {
        return $this->allocations($payment)
            ->groupBy(fn ($allocation) => $allocation->category_item_budget->budgetCategory->type->name)
            ->map(fn (Collection $allocations) => (float) $allocations->sum('amount'))
            ->all();
    }

    public function uacsCodes(IssuedPayment $payment): string
    {
        return $this->allocations($payment)->pluck('category_item_budget.uacs_code')->unique()->join(', ');
    }

    public function period(): string
    {
        return collect([$this->from, $this->to])
            ->map(fn (?string $date) => $date ? CarbonImmutable::parse($date)->format('m/d/Y') : '')
            ->join(' - ');
    }

    private function paymentQuery(): Builder
    {
        return IssuedPayment::sinceOpening()
            ->whereIn('mop_id', $this->paymentModes())
            ->where('fund_cluster_id', $this->fund_cluster_id)
            ->when($this->bank_account_id, fn (Builder $query, int $id) => $query->where('bank_account_id', $id))
            ->with([
                'bank_account.bank',
                'notice_of_cash_allocation',
                'disbursement_voucher.voucher_subtype',
                'disbursement_voucher.uacs_allocations.category_item_budget.budgetCategory',
            ])
            ->orderBy('serial_number')
            ->orderBy('id');
    }

    private function allocations(IssuedPayment $payment): Collection
    {
        return $payment->disbursement_voucher?->uacs_allocations ?? collect();
    }

    private function accountLabel(BankAccount $account): string
    {
        return "{$account->bank->name} - {$account->number}";
    }
}
