<?php

namespace Tests\Feature;

use App\Exports\CostCenterPreExport;
use App\Http\Middleware\EnsureUserHasSignature;
use App\Models\Campus;
use App\Models\CostCenter;
use App\Models\FundAllocation;
use App\Models\FundCluster;
use App\Models\MFO;
use App\Models\MfoFee;
use App\Models\Office;
use App\Models\User;
use App\Models\WpfType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CostCenterExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_includes_every_allocation_under_mysqls_default_list_limit(): void
    {
        DB::statement('SET SESSION group_concat_max_len = 1024');
        $fundCluster = FundCluster::create(['name' => '164']);
        $wfpType = WpfType::create(['type' => 'WFP', 'description' => 'WFP 2027']);
        $mfo = MFO::create(['name' => 'General Administration']);
        $fee = MfoFee::create(['name' => 'Tuition', 'm_f_o_s_id' => $mfo->id, 'fund_cluster_id' => $fundCluster->id]);
        $office = Office::create(['name' => 'Budget', 'code' => 'BUD', 'campus_id' => Campus::create(['name' => 'Test'])->id]);
        foreach (['Library', 'Registrar'] as $name) {
            $costCenter = CostCenter::create(['name' => $name, 'office_id' => $office->id, 'm_f_o_s_id' => $mfo->id, 'mfo_fee_id' => $fee->id, 'fund_cluster_id' => $fundCluster->id]);
            foreach (range(1, 60) as $i) {
                FundAllocation::create(['cost_center_id' => $costCenter->id, 'wpf_type_id' => $wfpType->id, 'fund_cluster_id' => $fundCluster->id, 'initial_amount' => '100000.25']);
            }
        }
        Excel::fake();

        $this->withoutMiddleware(EnsureUserHasSignature::class)
            ->actingAs(User::factory()->create())
            ->get("/export/cost-center?fund_cluster_id={$fundCluster->id}&wfp_type_id={$wfpType->id}&fileName=costs")
            ->assertOk();

        Excel::assertDownloaded('costs.xlsx', function (CostCenterPreExport $export) {
            $this->assertEquals(12000030, $export->total_allocated);
            $this->assertEquals(['Library' => 6000015, 'Registrar' => 6000015], $export->cost_centers->pluck('total_initial_amount', 'name')->all());

            return true;
        });
    }
}
