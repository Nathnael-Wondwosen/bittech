<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use App\Filament\Pages\Dashboard;
use App\Support\Theme\AdminTheme;
use Filament\FontProviders\LocalFontProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()                 // built-in login is rate limited (5 attempts / minute)
            ->profile(isSimple: false) // staff can change their own name & password
            ->passwordReset()         // "Forgot password?" link (needs working e-mail)
            ->multiFactorAuthentication([
                // Optional two-step login with an authenticator app; set up under Profile.
                AppAuthentication::make()->brandName('Bittech Admin')->recoverable(),
            ])
            ->brandName('BitTech Admin')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.6rem')
            ->favicon(asset('favicon.svg'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Website → Appearance drives the panel too: brand colour, dark sidebar colour, grey tone, fonts, corners.
            ->font(fn () => AdminTheme::bodyFamily(), provider: LocalFontProvider::class)
            ->colors(fn () => AdminTheme::filamentColors())
            ->spa()                   // faster navigation between admin pages
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.admin.theme-vars'))
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn () => view('filament.admin.sidebar-mark'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.admin.sidebar-footer'))
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn () => view('filament.admin.topbar-trail'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.admin.user-label'))
            ->navigationGroups([
                NavigationGroup::make('Rentals')->collapsible(false),
                NavigationGroup::make('Fleet')->collapsible(false),
                NavigationGroup::make('Website')->collapsible(false),
                NavigationGroup::make('System')->collapsible(false),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
