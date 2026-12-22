<?php

namespace App\Providers\Filament;

use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Widgets\FilamentInfoWidget;

class AdminPanelProvider extends SearchPanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel->id('admin'))
            ->default()
            ->path(config('filament.panel.path', 'admin'))
            ->domain(config('filament.panel.domain'))
            ->authGuard(config('filament.panel.auth_guard', 'web'))
            ->colors(['primary' => Color::Amber])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([FilamentInfoWidget::class]);
    }
}
