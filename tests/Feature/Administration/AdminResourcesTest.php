<?php

namespace Tests\Feature\Administration;

use App\Filament\Resources\CategoryItemsResource\Pages\ListCategoryItems;
use App\Filament\Resources\DailyTravelExpensesResource\Pages\EditDailyTravelExpenses;
use App\Filament\Resources\ElectricityMeterResource\Pages\ListElectricityMeters;
use App\Filament\Resources\ModeOfPaymentResource\Pages\ListModeOfPayments;
use App\Filament\Resources\OfficeResource;
use App\Filament\Resources\OfficeResource\Pages\EditOffice;
use App\Models\BudgetCategory;
use App\Models\Campus;
use App\Models\CategoryItems;
use App\Models\DisbursementVoucher;
use App\Models\Dte;
use App\Models\ElectricityMeter;
use App\Models\Mop;
use App\Models\Office;
use App\Models\PhilippineRegion;
use App\Models\Supply;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']);
        $this->actingAs($this->admin);
    }

    public function test_only_unused_records_can_be_deleted(): void
    {
        [$used, $unused] = [Mop::create(['name' => 'Check']), Mop::create(['name' => 'Barter'])];
        $this->createVoucher(['mop_id' => $used->id]);

        Livewire::test(ListModeOfPayments::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($used))
            ->assertNotified('Nothing was deleted')
            ->callAction(TestAction::make(DeleteAction::class)->table($unused));

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_a_bulk_delete_with_a_used_record_deletes_nothing(): void
    {
        [$used, $unused] = [Mop::create(['name' => 'Check']), Mop::create(['name' => 'Barter'])];
        $this->createVoucher(['mop_id' => $used->id]);

        Livewire::test(ListModeOfPayments::class)
            ->selectTableRecords([$used, $unused])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertNotified('Nothing was deleted');

        $this->assertModelExists($used);
        $this->assertModelExists($unused);

        Livewire::test(ListModeOfPayments::class)
            ->selectTableRecords([$unused])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertModelMissing($unused);
    }

    public function test_a_meter_billed_on_a_voucher_cannot_be_deleted(): void
    {
        $campus = Campus::create(['name' => 'Isulan', 'campus_code' => 'ISUL', 'address' => 'Isulan']);
        [$billed, $unbilled] = collect(['A-1', 'B-2'])->map(fn (string $number) => ElectricityMeter::create([
            'campus_id' => $campus->id, 'supplier_name' => 'SUKELCO', 'meter_number' => $number,
        ]));
        $this->createVoucher(['other_details' => [
            'type' => 'Electricity',
            'details' => [['bill_number' => '1', 'electricity_utility_type' => (string) $billed->id]],
        ]]);

        Livewire::test(ListElectricityMeters::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($billed))
            ->callAction(TestAction::make(DeleteAction::class)->table($unbilled));

        $this->assertModelExists($billed);
        $this->assertModelMissing($unbilled);
    }

    public function test_deleting_an_account_title_never_cascades_to_its_items(): void
    {
        $category = BudgetCategory::create(['name' => 'MOOE', 'type' => 2]);
        $title = CategoryItems::create(['budget_category_id' => $category->id, 'uacs_code' => '502', 'name' => 'Supplies']);
        $supply = Supply::create(['category_item_id' => $title->id, 'supply_code' => 'S-1']);

        Livewire::test(ListCategoryItems::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($title));

        $this->assertModelExists($title);
        $this->assertModelExists($supply);
    }

    public function test_an_office_with_employees_cannot_be_deleted_from_its_edit_page(): void
    {
        $campus = Campus::create(['name' => 'Isulan', 'campus_code' => 'ISUL', 'address' => 'Isulan']);
        [$staffed, $empty] = collect(['Budget', 'Annex'])->map(fn (string $name) => Office::create([
            'name' => $name, 'code' => strtoupper($name), 'campus_id' => $campus->id,
        ]));
        $this->admin->employee_information()->create(['full_name' => 'Admin', 'office_id' => $staffed->id]);

        Livewire::test(EditOffice::class, ['record' => $staffed->id])->callAction(DeleteAction::class);
        Livewire::test(EditOffice::class, ['record' => $empty->id])
            ->callAction(DeleteAction::class)
            ->assertRedirect(OfficeResource::getUrl('index'));

        $this->assertModelExists($staffed);
        $this->assertModelMissing($empty);
    }

    public function test_editing_a_daily_travel_rate_shows_and_keeps_its_own_region(): void
    {
        $regions = collect(['Region I', 'Region II'])->map(fn (string $name, int $index) => PhilippineRegion::create([
            'psgc_code' => $index, 'region_description' => $name, 'region_code' => $index,
        ]));
        $rate = Dte::create(['philippine_region_id' => $regions[1]->id, 'amount' => 1500]);

        Livewire::test(EditDailyTravelExpenses::class, ['record' => $rate->id])
            ->assertSee('Region II')
            ->fillForm(['amount' => 1800])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(1800, $rate->refresh()->amount);
        $this->assertSame($regions[1]->id, $rate->philippine_region_id);
    }

    private function createVoucher(array $attributes): DisbursementVoucher
    {
        return DisbursementVoucher::create($attributes + [
            'voucher_subtype_id' => 27,
            'user_id' => $this->admin->id,
            'signatory_id' => $this->admin->id,
            'tracking_number' => 'DV-1',
            'payee' => 'Payee',
        ]);
    }
}
