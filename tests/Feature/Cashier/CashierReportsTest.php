<?php

namespace Tests\Feature\Cashier;

use App\Actions\Cashier\RegisterCheckStub;
use App\Enums\ModeOfPayments;
use App\Filament\Cashier\Pages\Reports\AdviceOfChecksIssuedAndCancelled;
use App\Filament\Cashier\Pages\Reports\LddapAdaSummaryReport;
use App\Filament\Cashier\Pages\Reports\ReportOfAdviceToDebitAccountIssued;
use App\Filament\Cashier\Pages\Reports\ReportOfChecksIssued;
use App\Filament\Cashier\Pages\Reports\SliieReport;
use App\Filament\Pages\ManageSignatureSets;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\BudgetCategory;
use App\Models\Campus;
use App\Models\CategoryItemBudget;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\FundClusterGroup;
use App\Models\Mop;
use App\Models\NoticeOfCashAllocationTransaction;
use App\Models\Office;
use App\Models\Position;
use App\Models\User;
use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class CashierReportsTest extends TestCase
{
    use RefreshDatabase;

    private const REPORTS = [
        ReportOfChecksIssued::class,
        ReportOfAdviceToDebitAccountIssued::class,
        AdviceOfChecksIssuedAndCancelled::class,
        LddapAdaSummaryReport::class,
        SliieReport::class,
    ];

    private User $cashier;

    private FundCluster $fund;

    private BankAccount $account;

    private BankAccount $otherAccount;

    /** @var array<string, CategoryItemBudget> */
    private array $uacs = [];

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('cashier');
        $this->travelTo('2027-03-01 09:00:00');

        $campus = Campus::create(['name' => 'Test']);
        $office = Office::create(['name' => 'Cashier', 'code' => 'CSH', 'campus_id' => $campus->id]);
        $this->cashier = User::factory()->create();
        $this->cashier->employee_information()->create(['full_name' => 'Test Cashier', 'office_id' => $office->id]);
        config(["cashier.grants.$office->id.{$this->cashier->id}" => ['report', 'post', 'cancel', 'administer']]);
        $this->actingAs($this->cashier);

        foreach ([1 => 'MDS Check', 2 => 'Commercial Check', 3 => 'ADA'] as $id => $name) {
            Mop::forceCreate(['id' => $id, 'name' => $name]);
        }

        $group = FundClusterGroup::where('name', '101')->sole();
        $this->fund = FundCluster::create(['name' => '101', 'fund_cluster_group_id' => $group->id]);
        [$this->account, $this->otherAccount] = BankAccount::take(2)->get()->all();
        foreach ([$this->account, $this->otherAccount] as $account) {
            $account->update(['balance' => 10000]);
            $account->fund_cluster_groups()->sync([$group->id]);
            $account->notice_of_cash_allocations()->create([
                'number' => "NCA-$account->id", 'fund_cluster_group_id' => $group->id, 'allocated_at' => today(),
                'expiry_date' => today()->addYear(), 'allocated_amount' => 10000, 'remaining_amount' => 10000,
            ]);
        }

        foreach (['PS' => 1, 'MOOE' => 2] as $class => $type) {
            $category = BudgetCategory::create(['name' => $class, 'type' => $type]);
            $this->uacs[$class] = CategoryItemBudget::create([
                'budget_category_id' => $category->id, 'name' => $class, 'uacs_code' => "UACS-$class",
            ]);
        }
    }

    private function voucher(string $number, array $classes, string $ors = '202703-101-0001'): DisbursementVoucher
    {
        $voucher = DisbursementVoucher::create([
            'user_id' => $this->cashier->id, 'signatory_id' => $this->cashier->id, 'voucher_subtype_id' => 69,
            'payee' => "Payee $number", 'tracking_number' => $number, 'dv_number' => "DV-$number", 'ors_burs' => $ors,
            'current_step_id' => 17000, 'gross_amount' => array_sum($classes), 'fund_cluster_id' => $this->fund->id,
        ]);
        foreach ($classes as $class => $amount) {
            $voucher->uacs_allocations()->create(['category_item_budget_id' => $this->uacs[$class]->id, 'amount' => $amount]);
        }

        return $voucher;
    }

    private function pay(string $date, string $number, ModeOfPayments $mode, array $classes, ?BankAccount $account = null, string $ors = '202703-101-0001'): DisbursementVoucher
    {
        $this->travelTo("$date 16:00:00");
        $account ??= $this->account;

        return app(DisbursementVoucherWorkflowService::class)->makeChequeAda(
            $this->voucher($number, $classes, $ors), $mode->value, $number, [
                'bank_account_id' => $account->id,
                'notice_of_cash_allocation_id' => $account->notice_of_cash_allocations()->sole()->id,
            ],
        );
    }

    private function cancel(string $date, DisbursementVoucher $voucher, string $remarks): void
    {
        $this->travelTo("$date 23:30:00");
        app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($voucher, $remarks);
    }

    private function report(string $page, string $from, string $to, ?BankAccount $account = null): Testable
    {
        return Livewire::test($page)->fillForm([
            'fund_cluster_id' => $this->fund->id, 'bank_account_id' => $account?->id, 'from' => $from, 'to' => $to,
        ]);
    }

    public function test_reports_require_the_report_grant(): void
    {
        foreach (self::REPORTS as $page) {
            $this->get($page::getUrl(panel: 'cashier'))->assertOk()->assertSee('Test Cashier');
        }
        config(['cashier.grants' => [$this->cashier->employee_information->office_id => [$this->cashier->id => ['post']]]]);
        foreach (self::REPORTS as $page) {
            Livewire::test($page)->assertForbidden();
        }
    }

    public function test_reports_are_empty_at_opening_and_leave_out_retained_payments(): void
    {
        foreach (ModeOfPayments::cases() as $mode) {
            foreach ([['created_at' => '2027-02-20'], ['source' => 'legacy_dv'], ['affects_balance' => false]] as $i => $override) {
                $this->voucher("retained-$mode->value-$i", ['MOOE' => 77.70])->issued_payments()->create(array_merge([
                    'mop_id' => $mode->value, 'bank_account_id' => $this->account->id, 'fund_cluster_id' => $this->fund->id,
                    'serial_number' => "retained-$mode->value-$i", 'issued_at' => '2027-03-01', 'amount' => 77.70,
                    'status' => 'cancelled', 'cancelled_at' => '2027-03-01 10:00:00',
                ], $override));
            }
        }

        foreach ([null, '2027-03-01'] as $opening) {
            config(['cashier.opening_date' => $opening]);
            foreach (self::REPORTS as $page) {
                $report = $this->report($page, '2027-01-01', '2027-12-31')
                    ->assertSee('Issued: 0.00')->assertSee('Net: 0.00')->assertDontSee('retained')->assertDontSee('77.70');
                $opening ? $report->assertDontSee('Reports stay empty') : $report->assertSee('Reports stay empty');
            }
        }
    }

    public function test_new_payments_and_cancellations_reconcile_with_both_ledgers(): void
    {
        config(['cashier.opening_date' => '2027-03-01']);
        RegisterCheckStub::handle($this->account->id, '1001', '1003');
        RegisterCheckStub::handle($this->otherAccount->id, '9001', '9001');
        $this->pay('2027-03-02', '1001', ModeOfPayments::MDS_CHECK, ['MOOE' => 100.10]);
        $sameMonth = $this->pay('2027-03-03', '1002', ModeOfPayments::COMMERCIAL_CHECK, ['MOOE' => 250.25]);
        $laterMonth = $this->pay('2027-03-31', '1003', ModeOfPayments::MDS_CHECK, ['PS' => 40.40]);
        $this->pay('2027-03-04', 'ADA-1', ModeOfPayments::ADA, ['PS' => 200, 'MOOE' => 300.05], ors: '202612-101-0009');
        $ada = $this->pay('2027-03-05', 'ADA-2', ModeOfPayments::ADA, ['PS' => 60.60]);
        $this->pay('2027-03-06', '9001', ModeOfPayments::MDS_CHECK, ['MOOE' => 7.07], $this->otherAccount);
        $this->cancel('2027-03-31', $sameMonth, 'Wrong payee');
        $this->cancel('2027-04-01', $laterMonth, 'Stale check');
        $this->cancel('2027-04-01', $ada, 'Rejected by bank');

        $march = ['2027-03-01', '2027-03-31', $this->account];
        $april = ['2027-04-01', '2027-04-30', $this->account];

        $this->report(ReportOfChecksIssued::class, ...$march)
            ->assertSeeHtmlInOrder(['Issued: 390.75', 'still active: 100.10', 'Cancelled in the period: 250.25', 'Net: 140.50', 'MARCH 2027', '2027-03', '1001', '100.10', '1002', 'CANCELLED', '1003', '40.40', 'Grand Total', '140.50'])
            ->assertDontSee('Payee 1002')
            ->assertDontSee('ADA-1')->assertDontSee('9001');
        $this->report(ReportOfAdviceToDebitAccountIssued::class, ...$march)
            ->assertSeeHtmlInOrder(['Issued: 560.65', 'still active: 500.05', 'DV/Payroll No.', 'DV-ADA-1', 'UACS-PS/ UACS-MOOE', '500.05', 'ADA-2', 'Payee ADA-2', '60.60', 'Grand Total', '560.65'])
            ->assertDontSee('1001');
        $this->report(LddapAdaSummaryReport::class, ...$march)
            ->assertSeeHtmlInOrder(['1. Current Year', '2. Prior Years', 'Payee ADA-1', '200.00', 'TWO HUNDRED PESOS &amp; 00/100 ONLY', '2. Prior Years', 'Payee ADA-1', '300.05', 'THREE HUNDRED PESOS &amp; 05/100 ONLY'])
            ->assertDontSee('Payee ADA-2');

        $this->report(AdviceOfChecksIssuedAndCancelled::class, ...$march)
            ->assertSeeHtmlInOrder(['NCA-'.$this->account->id, 'Total ACIC Amount', '390.75', 'CANCELLED CHECK', '1002', 'Wrong payee', 'REPORT SUMMARY', '390.75'])
            ->assertDontSee('Stale check');
        $this->report(AdviceOfChecksIssuedAndCancelled::class, ...$april)
            ->assertSeeHtmlInOrder(['Net: -40.40', 'Total ACIC Amount', '0.00', 'CANCELLED CHECK', '1003', '03/31/2027', 'Stale check']);
        $this->report(SliieReport::class, ...$march)
            ->assertSeeHtmlInOrder(['Net: 560.65', 'ADA-1', '200.00', 'INVALIDATED', 'ADA-1', '300.05', 'INVALIDATED', 'ADA-2', '60.60', 'INVALIDATED'])
            ->assertDontSee('Rejected by bank');
        $this->report(SliieReport::class, ...$april)
            ->assertSeeHtmlInOrder(['Net: -60.60', 'NOTHING FOLLOWS', '0.00', 'INVALIDATED', 'ADA-2', '60.60', 'Rejected by bank']);

        foreach ([['2027-03-01', '2027-03-31', '-701.15'], ['2027-04-01', '2027-04-30', '101.00']] as [$from, $to, $movement]) {
            $this->assertEquals($movement, BankAccountTransaction::sinceOpening()->whereBelongsTo($this->account)
                ->whereBetween('transacted_at', [$from, $to])->sum('balance_change'));
            $this->assertEquals($movement, NoticeOfCashAllocationTransaction::sinceOpening()
                ->whereRelation('notice_of_cash_allocation', 'bank_account_id', $this->account->id)
                ->whereBetween('transacted_at', [$from, $to])->sum('balance_change'));
        }

        $this->report(ReportOfChecksIssued::class, '2027-03-01', '2027-03-31')->assertSee('9001')->assertSee('397.82');
    }

    public function test_vouchers_under_one_ada_number_print_on_one_form_per_class(): void
    {
        config(['cashier.opening_date' => '2027-03-01']);
        $this->travelTo('2027-03-05 09:00:00');
        $pay = function (string $tracking, string $number, array $classes, array $details = []) {
            $voucher = $this->voucher($tracking, $classes);
            $voucher->disbursement_voucher_particulars()->create(['purpose' => "Purpose $tracking", 'amount' => array_sum($classes)]);

            return app(DisbursementVoucherWorkflowService::class)->makeChequeAda($voucher, ModeOfPayments::ADA->value, $number, [
                'bank_account_id' => $this->account->id,
                'notice_of_cash_allocation_id' => $this->account->notice_of_cash_allocations()->sole()->id,
                ...$details,
            ]);
        };
        $pay('A', '101-03-001-2027', ['MOOE' => 5042.40], ['payee_bank_account' => 'BPI - 0161', 'withholding_tax' => '237.60']);
        $pay('B', '101-03-001-2027', ['MOOE' => 94]);
        $cancelled = $pay('C', '101-03-001-2027', ['MOOE' => 7]);
        $pay('D', '101-03-002-2027', ['PS' => 11]);
        $this->cancel('2027-04-02', $cancelled, 'Wrong payee');
        $march = ['2027-03-01', '2027-03-31'];

        $this->report(ReportOfAdviceToDebitAccountIssued::class, ...$march)
            ->assertSeeHtmlInOrder(['101-03-001-2027', 'Purpose A', '5,042.40', '- do -', 'Payee B', '- do -', 'Payee C', '101-03-002-2027', 'Payee D', '5,154.40']);
        $this->report(LddapAdaSummaryReport::class, '2027-03-01', '2027-04-30')->fillForm(['ada_number' => '101-03-001-2027'])
            ->assertSeeHtmlInOrder(['NCA-'.$this->account->id, 'BPI - 0161', 'UACS-MOOE', '5,280.00', '237.60', '5,042.40', 'Payee B', 'TOTAL', '5,374.00', '237.60', '5,136.40', 'FIVE THOUSAND ONE HUNDRED THIRTY-SIX PESOS &amp; 40/100 ONLY'])
            ->assertDontSee('Payee C')->assertDontSee('Payee D');
        $this->report(SliieReport::class, ...$march)
            ->assertSeeHtmlInOrder(['2027-03-001', '5,143.40', 'pcs of LDDAP-ADA: <strong>3', '2027-03-002', '11.00', 'pcs of LDDAP-ADA: <strong>1']);
        $this->report(SliieReport::class, '2027-04-01', '2027-04-30')
            ->assertSeeHtmlInOrder(['2027-03-001', 'pcs of LDDAP-ADA: <strong>0', 'INVALIDATED', '101-03-001-2027', '7.00', 'Wrong payee']);
    }

    public function test_long_registers_carry_their_balance_to_the_next_sheet(): void
    {
        config(['cashier.opening_date' => '2027-03-01']);
        RegisterCheckStub::handle($this->account->id, '1001', '1031');
        foreach (range(1001, 1031) as $number) {
            $this->pay('2027-03-02', (string) $number, ModeOfPayments::MDS_CHECK, ['MOOE' => 1.01]);
        }

        $this->report(ReportOfChecksIssued::class, '2027-03-01', '2027-03-31')->assertSeeHtmlInOrder([
            '1001', '1020', 'Subtotal', '20.20', 'Balance Brought Forward', '20.20', '1021', '1031', 'Subtotal', '31.31',
            'Balance Brought Forward', '31.31', 'Grand Total', '31.31', '>3</strong> sheet(s)',
        ]);
    }

    public function test_reports_print_whoever_holds_each_signatory_post(): void
    {
        config(['cashier.opening_date' => '2027-03-01']);
        $this->pay('2027-03-02', '101-03-001-2027', ModeOfPayments::ADA, ['MOOE' => 10]);
        $office = $this->cashier->employee_information->office;
        [$chief, $staff, $head] = collect(['Chief', 'Staff', 'Head'])->map(fn (string $name) => Position::create(['code' => $name, 'description' => $name]))->all();
        $employee = fn (string $name, ?Position $position = null) => User::factory()->create()->employee_information()
            ->create(['full_name' => $name, 'office_id' => $position ? $office->id : null, 'position_id' => $position?->id]);
        $cashier = $employee('ANA CHIEF', $chief);
        [$courier] = [$employee('BEN STAFF', $staff), $employee('CARA STAFF', $staff)];
        $designated = $employee('DAN DESIGNATED');
        $designated->designations()->create(['office_id' => $office->id, 'position_id' => $head->id, 'campus_id' => $office->campus_id]);
        $post = fn (string $role, Position $position) => ["$role.office_id" => $office->id, "$role.position_id" => $position->id, "$role.title" => "Title of $role"];

        $this->get(ManageSignatureSets::getUrl(panel: 'admin'))->assertForbidden();
        $this->actingAs(User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']));
        Filament::setCurrentPanel('admin');
        $page = Livewire::test(ManageSignatureSets::class);
        foreach ([...$post('cashier', $chief), ...$post('accountant', $head), ...$post('approver', $chief), ...$post('courier', $staff)] as $field => $value) {
            $page->set("data.$field", $value);
        }
        $page->assertSchemaStateSet(['cashier.employee_information_id' => $cashier->id, 'accountant.employee_information_id' => $designated->id, 'courier.employee_information_id' => null])
            ->assertDontSee('No active employee holds')
            ->call('save')
            ->assertHasFormErrors(['courier.employee_information_id'])
            ->set('data.courier.employee_information_id', $courier->id)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->actingAs($this->cashier);
        Filament::setCurrentPanel('cashier');
        $report = fn (string $class) => $this->report($class, '2027-03-01', '2027-03-31');
        $report(LddapAdaSummaryReport::class)->assertSeeInOrder(['DAN DESIGNATED', 'Title of accountant', 'ANA CHIEF', 'Title of approver', 'ANA CHIEF', 'Title of cashier']);
        $report(SliieReport::class)->assertSeeInOrder(['BEN STAFF', 'Title of courier']);

        $cashier->user->officers_in_charge()->attach($courier->user_id, ['type' => 'oic', 'valid_from' => '2027-03-01', 'valid_to' => '2027-03-02']);
        $report(ReportOfAdviceToDebitAccountIssued::class)->assertSeeInOrder(['BEN STAFF', 'OIC, Title of cashier'])->assertDontSee('ANA CHIEF');
        $this->travelTo('2027-03-03 09:00:00');
        $report(ReportOfAdviceToDebitAccountIssued::class)->assertSee('ANA CHIEF')->assertDontSee('OIC, ');

        $cashier->update(['position_id' => $staff->id]);
        $report(ReportOfAdviceToDebitAccountIssued::class)->assertSee('No active employee holds the position set for: Cashier, Approving Official.');
        $this->actingAs(User::firstWhere('email', 'sksusearch@sksu.edu.ph'));
        Filament::setCurrentPanel('admin');
        Livewire::test(ManageSignatureSets::class)->assertSee('No active employee holds')->call('save')->assertHasNoFormErrors();

        $employee('EVE SUCCESSOR', $chief);
        $this->actingAs($this->cashier);
        Filament::setCurrentPanel('cashier');
        $report(ReportOfAdviceToDebitAccountIssued::class)->assertSee('EVE SUCCESSOR')->assertDontSee('No active employee holds');
    }

    public function test_a_payment_that_differs_from_its_uacs_allocations_is_flagged(): void
    {
        config(['cashier.opening_date' => '2027-03-01']);
        $voucher = $this->pay('2027-03-02', 'ADA-1', ModeOfPayments::ADA, ['MOOE' => 90]);
        $this->report(SliieReport::class, '2027-03-01', '2027-03-31')->assertDontSee('do not match');
        $voucher->uacs_allocations()->update(['amount' => 80]);
        $this->report(SliieReport::class, '2027-03-01', '2027-03-31')->assertSee('do not match the amount paid for ADA-1');
        $this->report(SliieReport::class, '2027-03-01', '')->assertSee('Issued: 0.00');
    }
}
