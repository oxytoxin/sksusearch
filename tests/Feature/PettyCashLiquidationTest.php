<?php

namespace Tests\Feature;

use App\Http\Livewire\PettyCashVouchers\PettyCashVouchersCreate;
use App\Http\Livewire\PettyCashVouchers\PettyCashVouchersIndex;
use App\Models\Campus;
use App\Models\FundCluster;
use App\Models\PettyCashFundRecord;
use App\Models\PettyCashVoucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PettyCashLiquidationTest extends TestCase
{
    use RefreshDatabase;

    private function voucherWithTiedEntries(): PettyCashVoucher
    {
        $this->withoutVite();
        $this->freezeTime();
        Notification::fake();
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Custodian']);
        $campus = Campus::create(['name' => 'Test']);
        $fund = $user->petty_cash_fund()->create(['campus_id' => $campus->id]);
        $voucher = PettyCashVoucher::create([
            'tracking_number' => 'test', 'petty_cash_fund_id' => $fund->id, 'fund_cluster_id' => 1,
            'custodian_id' => $user->id, 'requisitioner_id' => $user->id, 'signatory_id' => $user->id,
            'amount_granted' => '100.00', 'amount_paid' => 0, 'pcv_date' => now(),
        ]);
        foreach (['75.00', '25.00'] as $balance) {
            $voucher->petty_cash_fund_records()->create([
                'petty_cash_fund_id' => $fund->id, 'type' => PettyCashFundRecord::DISBURSEMENT,
                'nature_of_payment' => 'Supplies', 'amount' => '50.00', 'running_balance' => $balance,
            ]);
        }

        $this->actingAs($user);

        return $voucher;
    }

    public function test_new_voucher_maximum_uses_the_final_balance_and_voucher_limit(): void
    {
        $voucher = $this->voucherWithTiedEntries();
        Livewire::test(PettyCashVouchersCreate::class)->assertSee('max="25.00"', false);

        $voucher->petty_cash_fund->update(['voucher_limit' => '10.00']);
        auth()->user()->refresh();
        Livewire::test(PettyCashVouchersCreate::class)->assertSee('max="10.00"', false);
    }

    public function test_save_checks_the_particulars_even_when_the_rendered_total_is_stale(): void
    {
        $voucher = $this->voucherWithTiedEntries();
        FundCluster::create(['id' => 1, 'name' => '101']);
        $form = Livewire::test(PettyCashVouchersCreate::class)->instance();
        $form->data = [
            'requisitioner_id' => auth()->id(), 'signatory_id' => auth()->id(), 'fund_cluster_id' => 1,
            'entity_name' => 'SKSU', 'payee' => 'Custodian', 'address' => null, 'responsibility_center' => null,
            'grand_total' => '20.00',
            'particulars' => [['name' => 'Supplies', 'amount' => '20.00'], ['name' => 'Delivery', 'amount' => '5.01']],
        ];
        $form->save();

        $this->assertSame(1, PettyCashVoucher::count());
        $this->assertSame('25.00', $voucher->petty_cash_fund->latest_petty_cash_fund_record->running_balance);
    }

    private function liquidate(string $paid): PettyCashVoucher
    {
        $voucher = $this->voucherWithTiedEntries();
        Livewire::test(PettyCashVouchersIndex::class)
            ->callTableAction('liquidate', $voucher, ['amount_paid' => $paid]);

        return $voucher->refresh();
    }

    public function test_refund_uses_the_final_line_when_timestamps_tie(): void
    {
        $voucher = $this->liquidate('49.75');
        $this->assertTrue($voucher->is_liquidated);
        $entry = $voucher->petty_cash_fund_records()->where('type', PettyCashFundRecord::REFUND)->sole();
        $this->assertSame('75.25', $entry->running_balance);
    }

    public function test_reimbursement_can_spend_exactly_the_remaining_balance(): void
    {
        $voucher = $this->liquidate('125.00');
        $this->assertTrue($voucher->is_liquidated);
        $entry = $voucher->petty_cash_fund_records()->where('type', PettyCashFundRecord::REIMBURSEMENT)->sole();
        $this->assertSame('0.00', $entry->running_balance);
    }

    public function test_reimbursement_cannot_spend_an_earlier_lines_balance(): void
    {
        $voucher = $this->liquidate('125.01');
        $this->assertFalse($voucher->is_liquidated);
        $this->assertSame('0.00', $voucher->amount_paid);
        $this->assertSame(2, $voucher->petty_cash_fund_records()->count());
    }
}
