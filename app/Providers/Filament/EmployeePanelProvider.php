<?php

namespace App\Providers\Filament;

use Filament\Panel;

class EmployeePanelProvider extends SearchPanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel->id('app'))
            ->strictAuthorization()
            ->path('employee')
            ->discoverResources(in: app_path('Filament/Employee/Resources'), for: 'App\\Filament\\Employee\\Resources')
            ->discoverPages(in: app_path('Filament/Employee/Pages'), for: 'App\\Filament\\Employee\\Pages');
    }
}
