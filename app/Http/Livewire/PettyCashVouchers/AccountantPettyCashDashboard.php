<?php

namespace App\Http\Livewire\PettyCashVouchers;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;

class AccountantPettyCashDashboard extends Component implements HasForms, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;

    public function render()
    {
        return view('livewire.petty-cash-vouchers.accountant-petty-cash-dashboard');
    }
}
