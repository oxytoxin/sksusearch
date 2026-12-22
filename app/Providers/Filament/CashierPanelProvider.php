<?php

namespace App\Providers\Filament;

use Filament\Panel;

class CashierPanelProvider extends SearchPanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel->id('cashier'))
            ->strictAuthorization()
            ->path('cashier')
            ->discoverResources(in: app_path('Filament/Cashier/Resources'), for: 'App\\Filament\\Cashier\\Resources')
            ->discoverPages(in: app_path('Filament/Cashier/Pages'), for: 'App\\Filament\\Cashier\\Pages');
    }
}
