<?php

namespace App\Filament\Main\Pages;

use App\Filament\Main\MainNavigation;
use Filament\Facades\Filament;
use Filament\Pages\Page;

class Dashboard extends Page
{
    protected string $view = 'filament.main.pages.dashboard';

    protected static ?string $title = '';

    protected static string|array $routeMiddleware = ['ensure.signature'];

    public static function registerNavigationItems(): void
    {
        MainNavigation::register(Filament::getCurrentPanel(), Filament::auth()->user());
    }
}
