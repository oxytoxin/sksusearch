<?php

namespace Tests\Feature\Consolidation;

use App\Enums\ActivityDesignStatus;
use App\Filament\Cashier\Pages\Reports\ReportOfChecksIssued;
use App\Filament\Cashier\Resources\Banks\BankResource;
use App\Filament\Employee\Resources\ActivityDesigns\ActivityDesignResource;
use App\Models\ActivityDesign;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\Campus;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\FundClusterGroup;
use App\Models\IssuedPayment;
use App\Models\Mop;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use App\Models\Office;
use App\Models\TravelOrder;
use App\Models\TravelOrderType;
use App\Models\User;
use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContractsTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $grants = []): User
    {
        $campus = Campus::create(['name' => 'Test']);
        $office = Office::create(['name' => 'Finance', 'code' => 'FIN', 'campus_id' => $campus->id]);
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Test Employee', 'office_id' => $office->id]);
        config(["cashier.grants.$office->id.$user->id" => $grants]);
        $this->actingAs($user);

        return $user;
    }

    public function test_panel_login_uses_jetstream_and_keeps_the_existing_dashboard(): void
    {
        $this->assertSame(url('/cashier/dashboard'), route('cashier.dashboard'));
        $this->get('/requisitioner/activity-designs')->assertRedirect(route('filament.main.auth.login'));
        $this->employee();
        $this->get('/requisitioner/activity-designs')->assertOk()->assertSee('Test Employee')->assertSee('printOutData');
        $this->get('/requisitioner/check-stubs')->assertForbidden();
        $this->post('/requisitioner/logout')->assertRedirect();
        $this->assertGuest();
        foreach (['admin', 'main'] as $id) {
            $this->get(route("filament.$id.auth.login"))->assertRedirect(route('login'));
        }
    }

    public function test_every_signed_in_user_with_a_contact_number_and_signature_reaches_the_dashboard(): void
    {
        $dashboard = '/requisitioner/dashboard';
        $this->get($dashboard)->assertRedirect(route('filament.main.auth.login'))->assertSessionHas('url.intended', url($dashboard));

        $user = $this->employee();
        $user->employee_information->update(['active' => false]);
        $this->get($dashboard)->assertRedirect(route('requisitioner.contact-number'));
        $user->employee_information->update(['contact_number' => '09170000000']);
        $this->get($dashboard)->assertRedirect(route('requisitioner.signature'));
        $user->signature()->create(['content' => 'signature']);

        $this->get($dashboard)->assertOk()
            ->assertSee('Basic Information')
            ->assertSee(route('requisitioner.travel-orders.index'))
            ->assertDontSee(ActivityDesignResource::getUrl(panel: 'main'));
        $this->get('/signatory/my-dashboard')->assertRedirect($dashboard);
        $this->get('/requisitioner')->assertRedirect($dashboard);
        $this->get('/requisitioner/activity-designs')->assertForbidden();
        $this->get('/requisitioner/check-stubs')->assertForbidden();
    }

    public function test_old_panel_links_open_the_merged_pages(): void
    {
        $this->get('/cashier')->assertRedirect('/requisitioner/dashboard');
        $this->get('/cashier/check-stubs/7')->assertRedirect('/requisitioner/check-stubs/7');
        $this->get('/employee/signatory-activity-designs/3?tab=approvals')->assertRedirect('/requisitioner/signatory-activity-designs/3?tab=approvals');
    }

    public function test_every_page_shows_the_same_sidebar_with_only_permitted_links(): void
    {
        $user = $this->employee(['report']);
        $user->employee_information->update(['contact_number' => '09170000000']);
        $user->signature()->create(['content' => 'signature']);
        $order = TravelOrder::forceCreate(['tracking_code' => 'TO-1', 'travel_order_type_id' => TravelOrderType::create(['name' => 'Official'])->id, 'date_from' => today(), 'date_to' => today(), 'purpose' => 'Visit']);
        $order->signatories()->attach($user, ['role' => 'approver', 'is_approved' => 0]);

        foreach (['/requisitioner/dashboard', '/requisitioner/travel-orders'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('fi-sidebar-nav')
                ->assertSee("--pending: '1'", false)
                ->assertSee(ActivityDesignResource::getUrl(panel: 'main'))
                ->assertSee(ReportOfChecksIssued::getUrl(panel: 'main'))
                ->assertDontSee(BankResource::getUrl(panel: 'main'))
                ->assertDontSee(route('archiver.view-archives'))
                ->assertDontSee(route('pcv.accountant.dashboard'));
        }
    }

    public function test_the_admin_account_cannot_open_cashier_banks_without_a_cashier_permission(): void
    {
        $admin = $this->employee();
        $admin->update(['email' => 'sksusearch@sksu.edu.ph']);
        foreach (['banks', 'banks/create', 'bank-accounts', 'bank-accounts/create'] as $page) {
            $this->get("/requisitioner/$page")->assertForbidden();
        }
    }

    public function test_reporting_does_not_grant_posting_or_account_access(): void
    {
        $user = $this->employee(['report']);
        config(['cashier.opening_date' => today()->toDateString()]);
        $this->get('/requisitioner/report-of-checks-issued')->assertOk();
        $this->assertTrue($user->can('cashier.report'));
        $this->assertFalse($user->can('viewAny', BankAccount::class));
        $this->assertFalse($user->canAny(['cashier.cancel', 'cashier.adjust', 'cashier.administer']));
        $this->expectException(AuthorizationException::class);
        app(DisbursementVoucherWorkflowService::class)->makeChequeAda(new DisbursementVoucher, 3, '');
    }

    public function test_registering_an_nca_requires_posting_rights_after_opening(): void
    {
        $poster = $this->employee(['post']);
        $this->assertFalse($poster->can('create', NoticeOfCashAllocation::class));

        config(['cashier.opening_date' => today()->toDateString()]);
        $this->assertTrue($poster->can('create', NoticeOfCashAllocation::class));
        $this->assertTrue($poster->can('viewAny', NoticeOfCashAllocationTransaction::class));
        $this->assertFalse($poster->can('create', BankAccount::class));

        $administrator = $this->employee(['administer']);
        $this->assertFalse($administrator->can('create', NoticeOfCashAllocation::class));
        $this->assertFalse($administrator->can('update', new NoticeOfCashAllocation));
        $this->assertTrue($administrator->can('create', BankAccount::class));
    }

    public function test_employee_updates_require_ownership_and_an_editable_state(): void
    {
        $owner = $this->employee();
        $other = User::factory()->create();
        $design = new ActivityDesign(['requisitioner_id' => $owner->id, 'status' => ActivityDesignStatus::RETURNED]);
        $dv = new DisbursementVoucher(['user_id' => $owner->id, 'current_step_id' => 1000]);
        foreach ([$design, $dv] as $record) {
            $this->assertTrue($owner->can('update', $record));
        }
        $design->status = ActivityDesignStatus::IN_APPROVAL;
        $dv->user_id = $other->id;
        $this->assertFalse($owner->can('update', $design));
        $this->assertFalse($owner->can('update', $dv));
    }

    public function test_opening_excludes_historical_evidence_even_when_issued_or_imported_later(): void
    {
        $user = $this->employee(['post', 'cancel']);
        $account = BankAccount::firstOrFail();
        $date = today()->toDateString();
        $dv = DisbursementVoucher::create([
            'user_id' => $user->id, 'signatory_id' => $user->id, 'voucher_subtype_id' => 69,
            'payee' => 'Custodian', 'tracking_number' => 'retained', 'current_step_id' => 18000, 'cheque_number' => 'old',
        ]);
        foreach ([['issued_at' => today()->subDay()], ['created_at' => today()->subDay()], ['affects_balance' => false], ['source' => 'legacy_dv'], []] as $i => $override) {
            $payment = $dv->issued_payments()->create(array_merge([
                'issued_at' => $date, 'bank_account_id' => $account->id, 'amount' => '43.20', 'serial_number' => $i ? "new-$i" : 'old',
            ], $override));
        }
        foreach ([null, 'invalid', '2026-02-30', today()->addDay()->toDateString()] as $opening) {
            config(['cashier.opening_date' => $opening]);
            $this->assertFalse($user->can('cashier.post'));
            $this->assertSame(0, IssuedPayment::sinceOpening()->count());
        }
        config(['cashier.opening_date' => $date]);
        $this->assertTrue($payment->is(IssuedPayment::sinceOpening()->sole()));
        try {
            app(DisbursementVoucherWorkflowService::class)->cancelChequeAda($dv);
            $this->fail('A retained cheque cannot be reversed.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('voucher', $e->errors());
        }
        $this->assertFalse($dv->fresh()->for_cancellation);
        $this->assertSame(5, $dv->issued_payments()->count());
        $this->assertDatabaseCount('bank_account_transactions', 0);
    }

    public function test_voucher_workflow_posts_and_reverses_one_audited_payment(): void
    {
        $user = $this->employee(['post', 'cancel']);
        config(['cashier.opening_date' => today()->toDateString()]);
        $group = FundClusterGroup::where('name', '164')->sole();
        $cluster = FundCluster::create(['name' => '164', 'fund_cluster_group_id' => $group->id]);
        $account = $group->bank_accounts()->firstOrFail();
        $account->update(['balance' => '1000.00']);
        $ada = Mop::create(['name' => 'ADA']);
        $dv = DisbursementVoucher::create([
            'user_id' => $user->id, 'signatory_id' => $user->id, 'voucher_subtype_id' => 69,
            'payee' => 'Custodian', 'tracking_number' => 'test', 'fund_cluster_id' => $cluster->id, 'current_step_id' => 17000, 'gross_amount' => '123.45',
        ]);
        $workflow = app(DisbursementVoucherWorkflowService::class);
        $workflow->makeChequeAda($dv, $ada->id, '164-01-001-2026', ['bank_account_id' => $account->id]);
        $payment = $dv->issued_payments()->sinceOpening()->sole();
        $this->assertSame('876.55', $account->fresh()->balance);
        $this->assertTrue($payment->posted_by->is($user));
        $this->assertTrue($payment->issued_by->is($user));
        $this->assertTrue($payment->bank_account_transaction->source->is($payment));
        $this->travel(1)->day();
        $workflow->cancelChequeAda($dv, 'Incorrect amount');
        $this->assertSame('1000.00', $account->fresh()->balance);
        $payment = IssuedPayment::sinceOpening()->sole();
        $this->assertTrue($payment->isCancelled());
        $this->assertFalse($payment->isIssued());
        $this->assertTrue($payment->cancelled_by->is($user));
        $this->assertSame('123.45', $payment->amount);
        $this->assertSame([
            today()->subDay()->toDateString() => '-123.45',
            today()->toDateString() => '123.45',
        ], BankAccountTransaction::sinceOpening()->orderBy('id')->pluck('balance_change', 'transacted_at')->all());
    }
}
