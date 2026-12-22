<?php

namespace Tests\Feature\Administration;

use App\Filament\Resources\BankResource;
use App\Filament\Resources\BankResource\Pages\CreateBank;
use App\Filament\Resources\BankResource\Pages\EditBank;
use App\Filament\Resources\BankResource\RelationManagers\BankAccountsRelationManager;
use App\Filament\Resources\FundClusterResource\Pages\EditFundCluster;
use App\Filament\Resources\FundClusterResource\RelationManagers\BankAccountsRelationManager as FundClusterAccounts;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\Campus;
use App\Models\CheckStub;
use App\Models\FundCluster;
use App\Models\FundClusterGroup;
use App\Models\Office;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class BankResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']);
        $this->admin->employee_information()->create(['full_name' => 'Admin']);
        $this->actingAs($this->admin);
    }

    public function test_the_admin_and_active_cashier_office_staff_manage_banks(): void
    {
        $cashier = $this->createStaff(officeGroupId: 4);
        $inactive = $this->createStaff(officeGroupId: 4, active: false);
        $accountant = $this->createStaff(officeGroupId: 2);

        foreach ([Bank::class, BankAccount::class] as $model) {
            $can = fn (User $user) => [$user->can('viewAny', $model), $user->can('create', $model), $user->can('update', new $model), $user->can('delete', new $model)];

            $this->assertSame([true, true, true, false], $can($this->admin));
            $this->assertSame([true, true, true, false], $can($cashier));
            $this->assertSame([false, false, false, false], $can($inactive));
            $this->assertSame([false, false, false, false], $can($accountant));
        }

        foreach ([[$this->admin, false], [$cashier, true]] as [$user, $allowed]) {
            $this->assertSame($allowed, $user->can('create', CheckStub::class));
            $this->assertSame($allowed, $user->can('viewAny', BankAccountTransaction::class));
        }

        $panel = Filament::getPanel('cashier');
        $this->assertTrue($cashier->canAccessPanel($panel));
        $this->assertFalse($inactive->canAccessPanel($panel));
        $this->assertFalse($accountant->canAccessPanel($panel));
        $this->assertFalse($this->admin->canAccessPanel($panel));

        $this->get(BankResource::getUrl('edit', ['record' => $this->createBank('DBP')]))->assertOk();
    }

    public function test_a_bank_can_be_created(): void
    {
        Livewire::test(CreateBank::class)
            ->fillForm(['name' => 'PNB', 'branch' => 'Tacurong', 'address' => 'Tacurong City'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('banks', ['name' => 'PNB', 'branch' => 'Tacurong', 'address' => 'Tacurong City']);
    }

    public function test_an_account_number_is_unique_only_within_its_bank(): void
    {
        $group = FundClusterGroup::firstOrCreate(['name' => '101']);
        [$dbp, $pnb] = [$this->createBank('DBP'), $this->createBank('PNB')];
        $account = ['number' => '99-1', 'fund_cluster_groups' => [$group->id]];

        $this->createAccount($dbp, $account)->assertHasNoFormErrors();
        $this->createAccount($dbp, $account)->assertHasFormErrors(['number' => 'unique']);
        $this->createAccount($pnb, $account)->assertHasNoFormErrors();

        $this->assertSame([1, 1], [$dbp->bank_accounts()->count(), $pnb->bank_accounts()->count()]);
        $this->assertTrue($dbp->bank_accounts()->sole()->fund_cluster_groups->sole()->is($group));
    }

    public function test_editing_an_account_keeps_a_fund_group_and_its_balance(): void
    {
        [$first, $second] = [FundClusterGroup::firstOrCreate(['name' => '101']), FundClusterGroup::firstOrCreate(['name' => '161'])];
        $bank = $this->createBank('DBP');
        $account = $bank->bank_accounts()->create(['number' => '99-1', 'balance' => 250]);
        $account->fund_cluster_groups()->attach($first);
        $edit = fn (array $data) => $this->accountsOf($bank)
            ->callAction(TestAction::make(EditAction::class)->table($account), $data);

        $edit(['fund_cluster_groups' => []])->assertHasFormErrors(['fund_cluster_groups' => 'required']);
        $edit(['fund_cluster_groups' => [$second->id], 'balance' => 9999])->assertHasNoFormErrors();

        $this->assertTrue($account->fund_cluster_groups()->sole()->is($second));
        $this->assertSame('250.00', $account->refresh()->balance);
    }

    public function test_a_fund_cluster_lists_only_its_parent_funds_accounts(): void
    {
        [$own, $other] = [FundClusterGroup::create(['name' => 'Own']), FundClusterGroup::create(['name' => 'Other'])];
        $bank = $this->createBank('DBP');
        [$listed, $hidden] = collect([$own, $other])->map(function (FundClusterGroup $group) use ($bank): BankAccount {
            $account = $bank->bank_accounts()->create(['number' => "$group->name-1"]);
            $account->fund_cluster_groups()->attach($group);

            return $account;
        });
        $cluster = FundCluster::create(['name' => 'Cluster', 'fund_source' => 'Fund', 'fund_cluster_group_id' => $own->id]);
        $orphan = FundCluster::create(['name' => 'Orphan', 'fund_source' => 'Fund']);

        Livewire::test(FundClusterAccounts::class, ['ownerRecord' => $cluster, 'pageClass' => EditFundCluster::class])
            ->assertCanSeeTableRecords([$listed])
            ->assertCanNotSeeTableRecords([$hidden]);
        $this->assertTrue(FundClusterAccounts::canViewForRecord($cluster, EditFundCluster::class));
        $this->assertFalse(FundClusterAccounts::canViewForRecord($orphan, EditFundCluster::class));
    }

    private function createStaff(int $officeGroupId, bool $active = true): User
    {
        $campus = Campus::create(['name' => 'Isulan']);
        $office = Office::create(['name' => 'Office', 'code' => 'OFFC', 'campus_id' => $campus->id, 'office_group_id' => $officeGroupId]);
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Staff', 'office_id' => $office->id, 'active' => $active]);

        return $user;
    }

    private function createBank(string $name): Bank
    {
        return Bank::forceCreate(['name' => $name, 'branch' => 'Isulan', 'address' => 'Isulan']);
    }

    private function accountsOf(Bank $bank): Testable
    {
        return Livewire::test(BankAccountsRelationManager::class, ['ownerRecord' => $bank, 'pageClass' => EditBank::class]);
    }

    private function createAccount(Bank $bank, array $data): Testable
    {
        return $this->accountsOf($bank)->callAction(TestAction::make(CreateAction::class)->table(), $data);
    }
}
