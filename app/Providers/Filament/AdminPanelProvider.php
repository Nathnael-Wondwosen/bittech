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
use Filament\Support\Colors\Color;
use App\Filament\Pages\Dashboard;
use App\Support\Theme\Theme;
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
            ->font('Plus Jakarta Sans Variable', provider: LocalFontProvider::class)
            // BitTech red & navy, or the published brand colours (Website → Appearance → Admin panel).
            ->colors(function () {
                $theme = Theme::current();
                $own = $theme['adminBrand'];

                return [
                    'primary' => Color::hex($own ? $theme['brand'] : '#e31e24'),
                    'gray' => Color::Slate,
                    'info' => Color::hex($own ? $theme['navy'] : '#1f3567'),
                ];
            })
            ->spa()                   // faster navigation between admin pages
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.view-site-link'))
            ->navigationGroups([
                NavigationGroup::make('Rentals'),
                NavigationGroup::make('Fleet'),
                NavigationGroup::make('Website'),
                NavigationGroup::make('System'),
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
