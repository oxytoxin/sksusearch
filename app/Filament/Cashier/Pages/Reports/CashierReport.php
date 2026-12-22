<?php

namespace App\Filament\Cashier\Pages\Reports;

use App\Models\BankAccount;
use App\Models\FundCluster;
use App\Models\IssuedPayment;
use App\Models\ReportSignatory;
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
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

abstract class CashierReport extends Page
{
    private const ROWS_PER_SHEET = 20;

    private const MAX_ROWS_BESIDE_CERTIFICATION = 10;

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

    /** @return Collection<int, Collection<int, IssuedPayment>> */
    #[Computed]
    public function sheets(): Collection
    {
        $sheets = $this->payments->chunk(self::ROWS_PER_SHEET)->map->values();
        $needsCertificationSheet = $sheets->isEmpty() || $sheets->last()->count() > self::MAX_ROWS_BESIDE_CERTIFICATION;

        if ($needsCertificationSheet) {
            $sheets->push(collect());
        }

        return $sheets->values();
    }

    public function isCancelled(IssuedPayment $payment): bool
    {
        return $payment->cancelled_at !== null && $payment->cancelled_at->toDateString() <= $this->to;
    }

    /** @param Collection<int, IssuedPayment> $payments */
    public function total(Collection $payments): float
    {
        return round($payments->reject($this->isCancelled(...))->sum('amount'), 2);
    }

    public function pageSize(): string
    {
        return '13in 8.5in';
    }

    public function periodName(): string
    {
        $from = CarbonImmutable::parse($this->from);

        return $this->isWithinOneMonth() && $from->day === 1 && $this->to === $from->endOfMonth()->toDateString()
            ? Str::upper($from->format('F Y'))
            : $this->period();
    }

    public function reportNumber(): string
    {
        return $this->isWithinOneMonth() ? CarbonImmutable::parse($this->from)->format('Y-m') : '';
    }

    public function issueDate(IssuedPayment $payment): string
    {
        return $payment->issued_at->format($this->isWithinOneMonth() ? 'j' : 'n/j');
    }

    public function natureOfPayment(IssuedPayment $payment): string
    {
        return Str::limit(Str::squish((string) $payment->disbursement_voucher?->disbursement_voucher_particulars->first()?->purpose), 60);
    }

    /** @return Collection<int, string> */
    public function uacsObjectCodes(IssuedPayment $payment, ?string $class = null): Collection
    {
        return $this->allocations($payment)
            ->when($class, fn (Collection $allocations) => $allocations->where('category_item_budget.budgetCategory.type.name', $class))
            ->pluck('category_item_budget.uacs_code')->unique()->values()
            ->map(fn (?string $code) => preg_replace('/^(\d{8})(\d{2})$/', "\$1\u{00A0}\$2", trim((string) $code)));
    }

    public function amountInWords(float $amount): string
    {
        $cents = (int) round($amount * 100);

        return Str::upper(Number::spell(intdiv($cents, 100))).' PESOS & '.sprintf('%02d', $cents % 100).'/100 ONLY';
    }

    #[Computed]
    public function signatories(): Collection
    {
        return ReportSignatory::all()->keyBy('role')->map->printed();
    }

    private function isWithinOneMonth(): bool
    {
        return $this->from && $this->to && substr($this->from, 0, 7) === substr($this->to, 0, 7);
    }

    #[Computed]
    public function fundClusterName(): ?string
    {
        return FundCluster::find($this->fund_cluster_id)?->name;
    }

    #[Computed]
    public function fundName(): string
    {
        $fund = FundCluster::find($this->fund_cluster_id);

        return Str::upper(trim((string) $fund?->fund_source) ?: (string) $fund?->name);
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
                'disbursement_voucher.disbursement_voucher_particulars',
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
