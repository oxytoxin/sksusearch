<?php

namespace Tests\Feature;

use App\Http\Livewire\Offices\OfficeDisbursementVouchersIndex;
use App\Http\Livewire\PettyCashVouchers\PettyCashFundReplenish;
use App\Models\Campus;
use App\Models\DisbursementVoucher;
use App\Models\DisbursementVoucherStep;
use App\Models\Office;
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

    public function test_a_cancelled_check_cannot_replenish_the_fund_and_a_replenished_check_cannot_be_cancelled(): void
    {
        $campus = Campus::create(['name' => 'Test']);
        $office = Office::create(['name' => 'Cashier', 'code' => 'CSH', 'campus_id' => $campus->id, 'office_group_id' => 4]);
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Custodian', 'office_id' => $office->id]);
        $fund = $user->petty_cash_fund()->create(['campus_id' => $campus->id]);
        DisbursementVoucherStep::create(['id' => 18000, 'process' => 'Cheque/ADA made for', 'recipient' => 'Requisitioner', 'sender' => 'by Cashier Staff', 'return_step_id' => 16000, 'office_group_id' => 4, 'enabled' => true]);
        [$cancelled, $kept] = collect(['100', '150'])->map(function ($amount) use ($user) {
            $dv = DisbursementVoucher::create([
                'user_id' => $user->id, 'signatory_id' => $user->id, 'voucher_subtype_id' => 69, 'payee' => 'Custodian',
                'tracking_number' => "dv-$amount", 'cheque_number' => $amount, 'current_step_id' => 18000, 'submitted_at' => now(),
            ]);
            $dv->disbursement_voucher_particulars()->create(['purpose' => 'Supplies', 'amount' => $amount]);

            return $dv;
        });
        $this->actingAs($user);
        $cancel = fn ($dv) => Livewire::test(OfficeDisbursementVouchersIndex::class)->callTableAction('cancel', $dv, ['cancellation_remarks' => 'Spoiled']);

        $cancel($cancelled);
        $this->assertNotNull($cancelled->fresh()->cancelled_at);
        foreach ([$cancelled, $kept] as $dv) {
            Livewire::test(PettyCashFundReplenish::class)->set('disbursement_voucher_id', $dv->id)->call('replenish');
        }
        $this->assertSame(['150.00'], $fund->petty_cash_fund_records()->pluck('running_balance')->all());

        $cancel($kept);
        $this->assertNull($kept->fresh()->cancelled_at);
        $this->assertFalse((bool) $kept->fresh()->for_cancellation);
    }
}
