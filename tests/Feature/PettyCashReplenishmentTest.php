<?php

namespace Tests\Feature;

use App\Http\Livewire\PettyCashVouchers\PettyCashFundReplenish;
use App\Models\DisbursementVoucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PettyCashReplenishmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_line_credits_the_custodians_fund_once_even_with_identical_timestamps(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $fund = $user->petty_cash_fund()->create(['campus_id' => 1]);
        $dv = DisbursementVoucher::create([
            'user_id' => $user->id, 'signatory_id' => $user->id, 'voucher_subtype_id' => 69,
            'payee' => 'Custodian', 'tracking_number' => 'test-dv', 'cheque_number' => '001',
        ]);
        foreach (['50.25', '925.00', '10.10'] as $amount) {
            $dv->disbursement_voucher_particulars()->create(['purpose' => 'Supplies', 'amount' => $amount]);
        }

        $form = Livewire::actingAs($user)->test(PettyCashFundReplenish::class);
        $form->set('disbursement_voucher_id', $dv->id)->call('replenish')->assertRedirect(route('pcv.index'));
        Livewire::test(PettyCashFundReplenish::class)->set('disbursement_voucher_id', $dv->id)->call('replenish');

        $entries = $fund->petty_cash_fund_records()->orderBy('id')->get();
        $this->assertSame(['50.25', '975.25', '985.35'], $entries->pluck('running_balance')->all());
        $this->assertSame(['dv'], $entries->pluck('recordable_type')->unique()->all());
        $this->assertSame([$dv->id], $entries->pluck('recordable_id')->unique()->all());
    }
}
