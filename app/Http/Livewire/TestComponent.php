<?php

namespace App\Http\Livewire;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;

class TestComponent extends Component implements HasForms, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected function getFormSchema(): array
    {
        return [];
    }

    public function test()
    {
    }

    public function render()
    {
        return view('livewire.test-component');
    }
}
