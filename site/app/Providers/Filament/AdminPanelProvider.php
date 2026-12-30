<?php

namespace App\Providers\Filament;

use App\Http\Controllers\AdminAppLoginController;
use App\Http\Controllers\UserGuideController;
use App\Http\Middleware\SetAdminLocale;
use Filament\Actions\Action;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The shop's web admin (/admin): Arabic by default with an English switch in the user menu. Owners see everything;
 * staff see the orders and the live orders screen (see the policies in app/Policies).
 */
class AdminPanelProvider extends PanelProvider
{
    /** In the app a settings page is only that page: nothing on it leads to the rest of the web panel. */
    private const PAGE_ONLY = '<style>.fi-topbar-ctn,.fi-topbar,.fi-sidebar,.fi-breadcrumbs{display:none!important}</style>';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(fn (): string => __('admin.brand'))
            ->brandLogo(fn (): string => asset('images/site/wordmark-pink.png'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#B8345C'),
                'gray' => Color::Stone,
            ])
            ->font('Tajawal', provider: GoogleFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::FOOTER, fn (): View => view('partials.made-by', ['adaptive' => true]))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => session(AdminAppLoginController::IN_APP) ? self::PAGE_ONLY : '')
            ->authenticatedRoutes(fn () => Route::get('/guide', UserGuideController::class)->name('guide'))
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('admin.nav.orders')),
                NavigationGroup::make(fn (): string => __('admin.nav.catalog')),
                NavigationGroup::make(fn (): string => __('admin.nav.shop')),
                NavigationGroup::make(fn (): string => __('admin.nav.reports')),
                NavigationGroup::make(fn (): string => __('admin.nav.team')),
            ])
            ->navigationItems([
                NavigationItem::make('live-orders')
                    ->label(fn (): string => __('admin.nav.live'))
                    ->url(fn (): string => route('ops.board'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->group(fn (): string => __('admin.nav.orders'))
                    ->sort(0),
                NavigationItem::make('guide')
                    ->label(fn (): string => __('admin.guide'))
                    ->url(fn (): string => route('filament.admin.guide'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->sort(50),
            ])
            ->userMenuItems([
                Action::make('language')
                    ->label(fn (): string => __('admin.language'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn (): string => route('admin.language')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([SetAdminLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
