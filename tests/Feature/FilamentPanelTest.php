<?php

namespace Tests\Feature;

use App\Filament\Resources\VoucherSubTypeResource\Pages\CreateVoucherSubType;
use App\Models\User;
use App\Models\VoucherCategory;
use App\Models\VoucherSubType;
use App\Models\VoucherType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_admin_can_open_the_panel(): void
    {
        $dashboard = route('filament.admin.pages.dashboard');
        $this->get($dashboard)->assertRedirect(route('filament.admin.auth.login'));
        $this->actingAs(User::factory()->create())->get($dashboard)->assertForbidden();

        $admin = User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']);
        $admin->employee_information()->create(['full_name' => 'Panel Admin']);
        $this->actingAs($admin)->get($dashboard)->assertOk()->assertSee('Panel Admin');
    }

    public function test_voucher_subtype_saves_both_document_lists_in_order(): void
    {
        $admin = User::factory()->create(['email' => 'sksusearch@sksu.edu.ph']);
        $category = VoucherCategory::create(['name' => 'Travel']);
        $type = VoucherType::create(['name' => 'Advance', 'voucher_category_id' => $category->id]);

        Livewire::actingAs($admin)->test(CreateVoucherSubType::class)
            ->fillForm([
                'voucher_type_id' => $type->id,
                'name' => 'Field visit',
                'documents' => [['name' => 'Order'], ['name' => 'Itinerary']],
                'liquidation_report_documents' => [['name' => 'Receipt']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $list = VoucherSubType::where('name', 'Field visit')->sole()->related_documents_list;
        $this->assertSame(['Order', 'Itinerary'], $list->documents);
        $this->assertSame(['Receipt'], $list->liquidation_report_documents);
    }
}
