<?php

namespace App\Providers\Filament;

use App\Filament\Main\Pages\Dashboard;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

class MainPanelProvider extends SearchPanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel->id('main'))
            ->path('requisitioner')
            ->strictAuthorization()
            ->pages([Dashboard::class])
            ->authenticatedRoutes(fn () => Route::redirect('/', '/requisitioner/dashboard')->name('home'))
            ->discoverResources(in: app_path('Filament/Employee/Resources'), for: 'App\\Filament\\Employee\\Resources')
            ->discoverResources(in: app_path('Filament/Cashier/Resources'), for: 'App\\Filament\\Cashier\\Resources')
            ->discoverPages(in: app_path('Filament/Cashier/Pages'), for: 'App\\Filament\\Cashier\\Pages')
            ->viteTheme('resources/css/main.css')
            ->font(
                'Rubik',
                url: 'https://fonts.googleapis.com/css2?family=Rubik&display=swap',
                provider: GoogleFontProvider::class,
            )
            ->sidebarWidth('16rem')
            ->topbar(false)
            ->userMenu(false)
            ->globalSearch(false)
            ->breadcrumbs(false)
            ->icons([PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => Heroicon::OutlinedChevronDoubleRight])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.main.head'))
            ->renderHook(PanelsRenderHook::BODY_START, fn (): View => view('filament.main.header'))
            ->renderHook(PanelsRenderHook::SIDEBAR_START, fn (): View => view('filament.main.close-sidebar'));
    }
}
