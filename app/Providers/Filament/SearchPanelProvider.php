<?php

namespace App\Providers\Filament;

use Filament\AvatarProviders\UiAvatarsProvider;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

abstract class SearchPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->homeUrl('/')
            ->colors(['primary' => '#0c6600'])
            ->brandName(config('app.name'))
            ->login(fn () => redirect()->route('login'))
            ->authGuard('web')
            ->darkMode(false)
            ->viteTheme('resources/css/admin.css')
            ->font(
                'DM Sans',
                url: 'https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&display=swap',
                provider: GoogleFontProvider::class,
            )
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop(false)
            ->collapsibleNavigationGroups()
            ->databaseNotifications(false)
            ->defaultAvatarProvider(UiAvatarsProvider::class)
            ->widgets([Widgets\AccountWidget::class])
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('additional-scripts'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): View => view('filament.collapse-new-sidebar-groups', [
                    'labels' => collect(filament()->getNavigation())->map->getLabel()->filter()->values(),
                ]),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
