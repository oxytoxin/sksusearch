<?php

namespace App\Http\Livewire\Offices;

use App\Models\DisbursementVoucher;
use App\Models\LiquidationReport;
use Livewire\Component;

class OfficeDashboard extends Component
{

    public function mount()
    {
        if (!in_array(auth()->user()->employee_information?->office->office_group_id, [1, 2, 3, 4, 5])) {
            abort(403, 'You are not allowed to access this page.');
        }
    }
    public function render()
    {
        return view('livewire.offices.office-dashboard', [
            'disbursement_vouchers_count' => DisbursementVoucher::whereRelation('current_step', 'office_group_id', '=', auth()->user()->employee_information->office->office_group_id)->count(),
            'liquidation_reports_count' => LiquidationReport::whereRelation('current_step', 'office_group_id', '=', auth()->user()->employee_information->office->office_group_id)->count()
        ]);
    }
}
