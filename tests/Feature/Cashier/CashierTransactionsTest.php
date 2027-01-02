<?php

namespace Tests\Feature\Cashier;

use App\Actions\Cashier\RecordDirectBankAdjustment;
use App\Actions\Cashier\RegisterCheckStub;
use App\Actions\Cashier\RegisterNoticeOfCashAllocation;
use App\Filament\Cashier\Pages\ManageDirectAdjustments;
use App\Filament\Cashier\Resources\BankAccounts\Pages\CreateBankAccount;
use App\Filament\Cashier\Resources\BankAccounts\Pages\EditBankAccount;
use App\Filament\Cashier\Resources\BankAccountTransactions\Pages\ListBankAccountTransactions;
use App\Filament\Cashier\Resources\CheckStubs\Pages\CreateCheckStub;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\NoticeOfCashAllocationResource;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages\CreateNoticeOfCashAllocation;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages\ViewNoticeOfCashAllocation;
use App\Filament\Cashier\Resources\NoticeOfCashAllocations\RelationManagers\TransactionsRelationManager;
use App\Filament\Pages\DisbursementVoucherFlowSimulator;
use App\Http\Livewire\PettyCashVouchers\PettyCashFundReplenish;
use App\Http\Livewire\Requisitioner\DisbursementVouchers\CashAdvanceReminders;
use App\Http\Livewire\Requisitioner\DisbursementVouchers\DisbursementVouchersCancelled;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\Campus;
use App\Models\CheckStub;
use App\Models\DisbursementVoucher;
use App\Models\DisbursementVoucherStep;
use App\Models\FundCluster;
use App\Models\FundClusterGroup;
use App\Models\IssuedPayment;
use App\Models\Mop;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use App\Models\Office;
use App\Models\Position;
use App\Models\User;
use App\Models\VoucherSubType;
use App\Models\VoucherType;
use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CashierTransactionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private BankAccount $mds;

    private BankAccount $trust;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-03-10 09:00:00');
        config(['cashier.opening_date' => '2027-03-01']);

        $campus = Campus::create(['name' => 'Test']);
        $office = Office::create(['name' => 'Cashier', 'code' => 'CSH', 'campus_id' => $campus->id]);
        $this->user = User::factory()->create();
        $this->user->employee_information()->create(['full_name' => 'Test Cashier', 'office_id' => $office->id]);
        $this->grant('post', 'adjust', 'cancel', 'administer');
        $this->actingAs($this->user);

        $this->mds = $this->accountFor('101');
        $this->trust = $this->accountFor('164');
    }

    public function test_a_check_debits_its_bank_and_nca_and_cancelling_restores_both_once(): void
    {
        $nca = $this->registerNca('1000.10');
        RegisterCheckStub::handle($this->mds->id, '000998', '000999');
        $dv = $this->voucher('101', '400.05');

        $this->issue($dv, 'MDS Check', $this->mds, $nca);

        $payment = $dv->issued_payments()->sole();
        $this->assertSame('000998', $payment->serial_number);
        $this->assertSame('000998', $dv->fresh()->cheque_number);
        $this->assertSame(['600.05', '600.05'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);
        $this->assertRejected('voucher', fn () => $this->issue($dv, 'MDS Check', $this->mds, $nca));

        $this->travel(2)->days();
        $workflow = app(DisbursementVoucherWorkflowService::class);
        $workflow->cancelChequeAda($dv, 'Wrong payee');
        $this->assertRejected('voucher', fn () => $workflow->cancelChequeAda($dv));

        $this->assertSame(['1000.10', '1000.10'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);
        foreach ([BankAccountTransaction::class, NoticeOfCashAllocationTransaction::class] as $ledger) {
            $entries = $ledger::sinceOpening()->orderBy('id')->get();
            $this->assertSame(['1000.10', '-400.05', '400.05'], $entries->pluck('balance_change')->all());
            $this->assertSame(['1000.10', '600.05', '1000.10'], $entries->pluck('resulting_balance')->all());
            $this->assertSame(['2027-03-10', '2027-03-10', '2027-03-12'], $entries->map(fn ($entry) => $entry->transacted_at->toDateString())->all());
        }
        $this->assertTrue($payment->refresh()->isCancelled());
        $this->assertTrue($payment->affects_balance);

        $next = $this->voucher('101', '1');
        $this->issue($next, 'MDS Check', $this->mds, $nca);
        $this->assertSame('000999', $next->fresh()->cheque_number);
    }

    public function test_an_exhausted_nca_becomes_usable_again_when_its_payment_is_cancelled(): void
    {
        $nca = $this->registerNca('500');
        $dv = $this->voucher('101', '500');

        $this->issue($dv, 'ADA', $this->mds, $nca);
        $this->assertSame(NoticeOfCashAllocation::STATUS_EXHAUSTED, $nca->fresh()->status);

        app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($dv);
        $this->assertSame(NoticeOfCashAllocation::STATUS_ACTIVE, $nca->fresh()->status);
    }

    public function test_vouchers_share_an_ada_number_and_are_cancelled_one_at_a_time(): void
    {
        $nca = $this->registerNca('500');
        [$cancelled, $kept] = [$this->voucher('101', '100.10'), $this->voucher('101', '50.05')];
        $this->issue($cancelled, 'ADA', $this->mds, $nca, '101-03-007-2027');
        $this->issue($kept, 'ADA', $this->mds, $nca, ' 101-03-007-2027 ');
        $this->assertSame(['349.85', '349.85'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);

        app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($cancelled);
        $this->assertSame(['449.95', '449.95'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);
        $this->assertSame(['101-03-007-2027', false], [$kept->fresh()->cheque_number, (bool) $kept->fresh()->for_cancellation]);
        $this->assertSame(['cancelled', 'issued'], IssuedPayment::orderBy('id')->pluck('status')->all());

        foreach ([' ', '11903001'] as $number) {
            $this->assertRejected('cheque_number', fn () => $this->issue($this->voucher('101', '10'), 'ADA', $this->mds, $nca, $number));
        }
    }

    public function test_a_cancelled_check_cannot_replenish_petty_cash_and_a_replenished_check_cannot_be_cancelled(): void
    {
        $fund = $this->user->petty_cash_fund()->create(['campus_id' => Campus::first()->id]);
        RegisterCheckStub::handle($this->trust->id, '000001', '000002');
        RecordDirectBankAdjustment::addition($this->trust->id, '300', BankAccountTransaction::CATEGORY_DEPOSIT, '2027-03-10');
        [$cancelled, $kept] = [$this->voucher('164', '100'), $this->voucher('164', '150')];
        $workflow = app(DisbursementVoucherWorkflowService::class);

        $this->issue($cancelled, 'Commercial Check', $this->trust);
        $workflow->cancelChequeAda($cancelled, 'Spoiled');
        $this->issue($kept, 'Commercial Check', $this->trust);
        foreach ([$cancelled, $kept] as $dv) {
            Livewire::test(PettyCashFundReplenish::class)->set('disbursement_voucher_id', $dv->id)->call('replenish');
        }

        $this->assertSame(['150.00'], $fund->petty_cash_fund_records()->pluck('running_balance')->all());
        $this->assertRejected('voucher', fn () => $workflow->cancelChequeAda($kept, 'Spoiled'));
        $this->assertSame('150.00', $this->trust->fresh()->balance);
    }

    public function test_a_cancelled_cash_advance_no_longer_needs_liquidation(): void
    {
        VoucherSubType::create(['id' => 3, 'name' => 'Activity', 'voucher_type_id' => VoucherType::create(['id' => 1, 'name' => 'Cash Advances', 'voucher_category_id' => 1])->id]);
        RecordDirectBankAdjustment::addition($this->trust->id, '100', BankAccountTransaction::CATEGORY_DEPOSIT, '2027-03-10');
        $dv = $this->voucher('164', '100');
        $dv->update(['voucher_subtype_id' => 3, 'other_details' => ['activity_date_from' => '', 'activity_date_to' => '']]);

        $this->issue($dv, 'ADA', $this->trust);
        $this->assertSame([$dv->id], DisbursementVoucher::forLiquidation()->pluck('id')->all());
        $reminder = $dv->cash_advance_reminder()->sole();
        $reminder->update(['step' => 2]);
        [, $accountant] = array_map(function (array $holder) {
            [$name, $officeId, $positionId] = $holder;
            Office::forceCreate(['id' => $officeId, 'name' => $name, 'code' => $name, 'campus_id' => Campus::first()->id]);
            Position::forceCreate(['id' => $positionId, 'code' => $name, 'description' => $name]);
            $user = User::factory()->create();
            $user->employee_information()->create(['full_name' => $name, 'office_id' => $officeId, 'position_id' => $positionId]);

            return $user;
        }, [['President', 51, 34], ['Accountant', 3, 15]]);
        Livewire::actingAs($accountant)->test(CashAdvanceReminders::class)->assertCanSeeTableRecords([$reminder]);

        $this->actingAs($this->user);
        app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($dv);
        $this->assertSame([], DisbursementVoucher::forLiquidation()->pluck('id')->all());
        Livewire::test(DisbursementVouchersCancelled::class)->assertCanSeeTableRecords([$dv])->assertTableColumnStateSet('status', 'Cancelled', $dv);
        Livewire::actingAs($accountant)->test(CashAdvanceReminders::class)->assertCanNotSeeTableRecords([$reminder]);
    }

    public function test_an_nca_pays_through_its_expiry_date_and_not_after(): void
    {
        $nca = $this->registerNca('500', expiry: '2027-03-11');

        $this->travelTo('2027-03-11 23:30:00');
        $this->issue($this->voucher('101', '100'), 'ADA', $this->mds, $nca);

        $this->travelTo('2027-03-12 00:30:00');
        $this->assertRejected('notice_of_cash_allocation_id', fn () => $this->issue($this->voucher('101', '100'), 'ADA', $this->mds, $nca));
        $this->assertSame('400.00', $nca->fresh()->remaining_amount);
    }

    public function test_a_rejected_payment_leaves_balances_ledgers_and_check_numbers_untouched(): void
    {
        $nca = $this->registerNca('500');
        $this->mds->update(['balance' => '399.99']);
        $stub = RegisterCheckStub::handle($this->mds->id, '100', '110');
        $dv = $this->voucher('101', '400');

        $this->assertRejected('bank_account_id', fn () => $this->issue($dv, 'MDS Check', $this->mds, $nca));
        $this->assertRejected('notice_of_cash_allocation_id', fn () => $this->issue($dv, 'MDS Check', $this->mds));
        $this->assertRejected('bank_account_id', fn () => $this->issue($dv, 'MDS Check', $this->trust));
        $unassigned = $this->voucher('101', '400');
        $unassigned->update(['fund_cluster_id' => null]);
        $this->assertRejected('bank_account_id', fn () => $this->issue($unassigned, 'ADA', $this->mds, $nca));
        $this->assertRejected('mop_id', fn () => $this->issue($dv, 'Others', $this->mds, $nca));
        $this->assertRejected('cheque_number', fn () => $this->issue($dv, 'MDS Check', $this->mds, $nca, '105'));

        $this->assertSame(['399.99', '500.00'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);
        $this->assertSame([100, 0], [(int) $stub->fresh()->next_number, (int) $stub->fresh()->consumed_count]);
        $this->assertSame(0, IssuedPayment::count());
        $this->assertSame(1, BankAccountTransaction::count());
        $this->assertNull($dv->fresh()->cheque_number);
    }

    public function test_check_ranges_cannot_overlap_and_run_out_at_their_last_number(): void
    {
        RecordDirectBankAdjustment::addition($this->trust->id, '1000', BankAccountTransaction::CATEGORY_DEPOSIT, '2027-03-10');
        $stub = RegisterCheckStub::handle($this->trust->id, '200', '200');

        foreach ([['200', '210'], ['190', '200'], ['100', '300']] as [$start, $end]) {
            $this->assertRejected('start_number', fn () => RegisterCheckStub::handle($this->trust->id, $start, $end));
        }
        $this->assertRejected('end_number', fn () => RegisterCheckStub::handle($this->trust->id, '300', '299'));
        RegisterCheckStub::handle($this->mds->id, '200', '210');

        $this->issue($this->voucher('164', '10'), 'Commercial Check', $this->trust);
        $this->assertSame(CheckStub::STATUS_EXHAUSTED, $stub->fresh()->status);
        $this->assertRejected('cheque_number', fn () => $this->issue($this->voucher('164', '10'), 'Commercial Check', $this->trust));

        RegisterCheckStub::handle($this->trust->id, '201', '210');
        $dv = $this->voucher('164', '10');
        $this->issue($dv, 'Commercial Check', $this->trust);
        $this->assertSame('201', $dv->fresh()->cheque_number);
    }

    public function test_a_check_range_cannot_include_a_number_already_issued(): void
    {
        IssuedPayment::create([
            'bank_account_id' => $this->trust->id, 'serial_number' => '000305', 'issued_at' => '2026-01-01',
            'amount' => 1, 'source' => IssuedPayment::SOURCE_LEGACY_DV, 'affects_balance' => false,
        ]);

        $this->assertRejected('start_number', fn () => RegisterCheckStub::handle($this->trust->id, '000300', '000305'));
        $this->assertSame(6, RegisterCheckStub::handle($this->trust->id, '000306', '000310')->number_padding);
    }

    public function test_adjustments_stay_within_the_balance_and_the_open_period(): void
    {
        $add = fn (string $amount, string $date = '2027-03-10', string $category = 'deposit') => RecordDirectBankAdjustment::addition($this->trust->id, $amount, $category, $date);
        $deduct = fn (string $amount, string $category = 'reversion') => RecordDirectBankAdjustment::deduction($this->trust->id, $amount, $category, '2027-03-10');

        $add('0.10', '2027-03-01');
        $add('0.20');
        $deduct('0.30');
        $this->assertSame('0.00', $this->trust->fresh()->balance);

        $this->assertRejected('bank_account_id', fn () => $deduct('0.01'));
        $this->assertRejected('transacted_at', fn () => $add('1', '2027-02-28'));
        $this->assertRejected('transacted_at', fn () => $add('1', '2027-03-11'));
        $this->assertRejected('amount', fn () => $add('-1'));
        $this->assertRejected('category', fn () => $add('1', category: 'issued_payment'));
        $this->assertRejected('category', fn () => $add('1', category: 'beginning_balance'));
        $this->assertRejected('category', fn () => $deduct('1', 'deposit'));
        $this->assertSame(3, BankAccountTransaction::count());
    }

    public function test_a_fund_101_adjustment_moves_its_nca_and_bank_balance_together(): void
    {
        $expiring = $this->registerNca('100', expiry: '2027-03-11');
        $current = RegisterNoticeOfCashAllocation::handle('NCA-2', '500', '2027-03-10', '2027-03-31', $this->mds->id);
        $this->travelTo('2027-03-12 09:00:00');
        $deduct = fn (string $amount, ?int $nca) => RecordDirectBankAdjustment::deduction($this->mds->id, $amount, 'reversion', '2027-03-12', 'Lapsed', $nca);
        $balances = fn () => [$expiring->fresh()->remaining_amount, $current->fresh()->remaining_amount, $this->mds->fresh()->balance];

        $this->assertRejected('notice_of_cash_allocation_id', fn () => $deduct('1', null));
        $this->assertRejected('notice_of_cash_allocation_id', fn () => $deduct('100.01', $expiring->id));
        $this->mds->notice_of_cash_allocations()->whereKey($current->id)->update(['bank_account_id' => $this->trust->id]);
        $this->assertRejected('notice_of_cash_allocation_id', fn () => $deduct('1', $current->id));
        $current->fresh()->update(['bank_account_id' => $this->mds->id]);
        $this->assertSame(['100.00', '500.00', '600.00'], $balances());

        $deduct('100', $expiring->id);
        $this->assertSame(['0.00', '500.00', '500.00'], $balances());
        $this->assertSame(NoticeOfCashAllocation::STATUS_EXHAUSTED, $expiring->fresh()->status);

        RecordDirectBankAdjustment::addition($this->mds->id, '20.05', 'deposit', '2027-03-12', null, $current->id);
        $this->assertSame(['0.00', '520.05', '520.05'], $balances());
        $entry = $current->transactions()->latest('id')->first();
        $this->assertSame(['deposit', '20.05', '520.05'], [$entry->type, $entry->balance_change, $entry->resulting_balance]);
        $this->assertSame(4, NoticeOfCashAllocationTransaction::count());
    }

    public function test_an_nca_is_registered_once_on_a_fund_101_account(): void
    {
        $this->registerNca('500');

        $this->assertRejected('number', fn () => $this->registerNca('500'));
        $this->assertRejected('bank_account_id', fn () => RegisterNoticeOfCashAllocation::handle('NCA-2', '1', '2027-03-10', '2027-03-31', $this->trust->id));
        $this->assertRejected('expiry_date', fn () => RegisterNoticeOfCashAllocation::handle('NCA-2', '1', '2027-03-10', '2027-03-09', $this->mds->id));
        $this->assertSame('500.00', $this->mds->fresh()->balance);
        $this->assertSame(1, NoticeOfCashAllocation::count());
    }

    public function test_nothing_is_posted_without_a_grant_or_before_the_opening_date(): void
    {
        $adjust = fn () => RecordDirectBankAdjustment::addition($this->trust->id, '1', BankAccountTransaction::CATEGORY_DEPOSIT, '2027-03-10');

        $this->grant('report', 'post', 'administer');
        $this->assertDenied($adjust);
        $this->get(ManageDirectAdjustments::getUrl(panel: 'main'))->assertForbidden();

        $this->grant('report');
        $this->assertDenied(fn () => RegisterCheckStub::handle($this->trust->id, '1', '2'));
        $this->assertDenied(fn () => $this->registerNca('1'));

        $this->grant('post', 'adjust', 'cancel', 'administer');
        config(['cashier.opening_date' => null]);
        $this->assertDenied($adjust);
        $this->assertDenied(fn () => $this->registerNca('1'));
        $this->assertSame(0, NoticeOfCashAllocation::count() + BankAccountTransaction::count());
    }

    public function test_the_adjustment_page_posts_a_double_submission_once(): void
    {
        Filament::setCurrentPanel('main');

        Livewire::test(ManageDirectAdjustments::class)
            ->fillForm(['bank_account_id' => $this->trust->id, 'amount' => '250.50', 'remarks' => 'Collections'])
            ->call('submit')
            ->assertHasNoFormErrors()
            ->call('submit')
            ->assertHasFormErrors(['bank_account_id', 'amount'])
            ->fillForm(['bank_account_id' => $this->trust->id, 'direction' => 'deduction', 'category' => 'fund_transfer', 'amount' => '250.51'])
            ->call('submit')
            ->assertHasFormErrors(['bank_account_id'])
            ->assertFormFieldHidden('notice_of_cash_allocation_id');

        $nca = $this->registerNca('500');
        Livewire::test(ManageDirectAdjustments::class)
            ->fillForm(['bank_account_id' => $this->mds->id, 'direction' => 'deduction', 'category' => 'reversion', 'amount' => '500'])
            ->call('submit')
            ->assertHasFormErrors(['notice_of_cash_allocation_id'])
            ->fillForm(['notice_of_cash_allocation_id' => $nca->id])
            ->call('submit')
            ->assertHasNoFormErrors();
        $this->assertSame(['0.00', '0.00'], [$this->mds->fresh()->balance, $nca->fresh()->remaining_amount]);

        $this->assertSame('250.50', $this->trust->fresh()->balance);
        Livewire::test(ListBankAccountTransactions::class)
            ->assertCanSeeTableRecords(BankAccountTransaction::all())
            ->assertSee('Collections')
            ->assertSee('Test Cashier');
    }

    public function test_the_cashier_pages_register_accounts_ranges_and_ncas(): void
    {
        Filament::setCurrentPanel('main');
        $group = FundClusterGroup::where('name', '163')->sole();

        Livewire::test(CreateBankAccount::class)
            ->fillForm(['bank_id' => $this->trust->bank_id, 'number' => $this->trust->number, 'fund_cluster_groups' => [$group->id]])
            ->call('create')
            ->assertHasFormErrors(['number'])
            ->fillForm(['number' => '9999-0001'])
            ->call('create')
            ->assertHasNoFormErrors();
        $account = BankAccount::where('number', '9999-0001')->sole();
        $this->assertTrue($account->fund_cluster_groups->sole()->is($group));

        Livewire::test(EditBankAccount::class, ['record' => $account->id])
            ->fillForm(['fund_cluster_groups' => [$group->id, FundClusterGroup::where('name', '161')->value('id')]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(2, $account->fund_cluster_groups()->count());

        Livewire::test(CreateCheckStub::class)
            ->fillForm(['bank_account_id' => $account->id, 'start_number' => '0050', 'end_number' => '0059'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame('0050', $account->check_stubs()->sole()->nextSerialNumber());
        Livewire::test(CreateCheckStub::class)
            ->fillForm(['bank_account_id' => $account->id, 'start_number' => '0059', 'end_number' => '0060'])
            ->call('create')
            ->assertHasFormErrors(['start_number']);

        Livewire::test(CreateNoticeOfCashAllocation::class)
            ->fillForm(['number' => 'NCA-9', 'bank_account_id' => $this->mds->id, 'allocated_amount' => '750', 'expiry_date' => '2027-03-31'])
            ->call('create')
            ->assertHasNoFormErrors();
        $nca = NoticeOfCashAllocation::sole();
        $this->assertSame('750.00', $nca->remaining_amount);

        $this->get(NoticeOfCashAllocationResource::getUrl('view', ['record' => $nca], panel: 'main'))->assertOk();
        Livewire::test(TransactionsRelationManager::class, ['ownerRecord' => $nca, 'pageClass' => ViewNoticeOfCashAllocation::class])
            ->assertCanSeeTableRecords($nca->transactions);
    }

    public function test_active_cashier_office_staff_have_every_cashier_permission_without_grants(): void
    {
        $this->grant();
        $this->user->employee_information->office->update(['office_group_id' => 4]);
        $this->user->refresh();

        foreach (['banks', 'bank-accounts', 'check-stubs/create', 'notice-of-cash-allocations/create', 'bank-account-transactions', 'manage-direct-adjustments', 'report-of-checks-issued'] as $page) {
            $this->get("/requisitioner/$page")->assertOk();
        }
        RecordDirectBankAdjustment::addition($this->trust->id, '100', BankAccountTransaction::CATEGORY_DEPOSIT, '2027-03-10');
        $dv = $this->voucher('164', '100');
        $this->issue($dv, 'ADA', $this->trust);
        app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($dv);
        $this->assertSame('100.00', $this->trust->fresh()->balance);

        $this->user->employee_information->update(['active' => false]);
        $this->get('/requisitioner/check-stubs')->assertForbidden();
        $this->assertFalse($this->user->fresh()->can('cashier.post'));
    }

    public function test_the_flow_simulator_records_a_check_locally_and_offers_no_payment_elsewhere(): void
    {
        foreach ([16000, 17000, 18000] as $id) {
            DisbursementVoucherStep::create(['id' => $id, 'process' => 'Received in', 'recipient' => 'Cashier', 'sender' => 'by Cashier Staff', 'return_step_id' => 16000, 'enabled' => true]);
        }
        $nca = $this->registerNca('500');
        $dv = $this->voucher('101', '400.05');
        $dv->update(['previous_step_id' => 16000, 'submitted_at' => now()]);
        $mop = Mop::forceCreate(['id' => 1, 'name' => 'MDS Check']);
        $this->actingAs(User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']));
        Filament::setCurrentPanel('admin');
        $simulator = fn () => Livewire::test(DisbursementVoucherFlowSimulator::class)->set('selectedVoucherId', $dv->id);

        $simulator()->assertDontSee('Record Cheque/ADA');

        $this->app['env'] = 'local';
        $loaded = fn () => $simulator()->set('chequeAdaData.mop_id', $mop->id)->set('chequeAdaData.bank_account_id', $this->mds->id);
        $loaded()->assertSee('Record Cheque/ADA')
            ->call('makeChequeAda')
            ->assertHasErrors('chequeAdaData.notice_of_cash_allocation_id')
            ->set('chequeAdaData.notice_of_cash_allocation_id', $nca->id)
            ->call('makeChequeAda')
            ->assertHasErrors('chequeAdaData.cheque_number');
        $this->assertNull($dv->fresh()->cheque_number);

        RegisterCheckStub::handle($this->mds->id, '000998', '000999');
        $loaded()->set('chequeAdaData.notice_of_cash_allocation_id', $nca->id)
            ->call('makeChequeAda')
            ->assertHasNoErrors();

        $this->assertSame('000998', $dv->fresh()->cheque_number);
        $this->assertSame('99.95', $nca->fresh()->remaining_amount);
    }

    private function grant(string ...$abilities): void
    {
        $office = $this->user->employee_information->office_id;
        config(["cashier.grants.$office.{$this->user->id}" => $abilities]);
    }

    private function accountFor(string $group): BankAccount
    {
        return FundClusterGroup::where('name', $group)->sole()->bank_accounts()->firstOrFail();
    }

    private function registerNca(string $amount, string $expiry = '2027-03-31'): NoticeOfCashAllocation
    {
        return RegisterNoticeOfCashAllocation::handle('NCA-1', $amount, today()->toDateString(), $expiry, $this->mds->id);
    }

    private function voucher(string $group, string $amount): DisbursementVoucher
    {
        $cluster = FundCluster::firstOrCreate(
            ['name' => $group],
            ['fund_cluster_group_id' => FundClusterGroup::where('name', $group)->value('id')],
        );
        $dv = DisbursementVoucher::create([
            'user_id' => $this->user->id, 'signatory_id' => $this->user->id, 'voucher_subtype_id' => 69, 'payee' => 'Supplier',
            'tracking_number' => uniqid('DV-'), 'current_step_id' => 17000, 'fund_cluster_id' => $cluster->id,
        ]);
        $dv->disbursement_voucher_particulars()->create(['purpose' => 'Supplies', 'amount' => $amount]);

        return $dv;
    }

    private function issue(DisbursementVoucher $dv, string $mop, BankAccount $account, ?NoticeOfCashAllocation $nca = null, string $number = ''): void
    {
        $number = $number ?: ($mop === 'ADA' ? '101-03-001-2027' : '');
        $mopId = (Mop::where('name', $mop)->first() ?? Mop::create(['name' => $mop]))->id;

        app(DisbursementVoucherWorkflowService::class)->makeChequeAda($dv, $mopId, $number, [
            'bank_account_id' => $account->id,
            'notice_of_cash_allocation_id' => $nca?->id,
        ]);
    }

    private function assertRejected(string $field, Closure $post): void
    {
        try {
            $post();
        } catch (ValidationException $exception) {
            $this->assertSame([$field], array_keys($exception->errors()));

            return;
        }

        $this->fail("Expected a validation error on $field.");
    }

    private function assertDenied(Closure $post): void
    {
        try {
            $post();
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the cashier grant to be required.');
    }
}
