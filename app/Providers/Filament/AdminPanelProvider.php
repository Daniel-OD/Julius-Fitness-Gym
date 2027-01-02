<?php

namespace App\Providers\Filament;

use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Auth\Login;
use App\Filament\Auth\TwoStepSettings;
use App\Filament\Office\Pages\CloseDay;
use App\Filament\Office\Pages\Dashboard as OfficeDashboard;
use App\Filament\Office\Pages\SellProducts;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Settings;
use App\Filament\Resources\CheckIns\CheckInResource;
use App\Filament\Resources\DayClosings\DayClosingResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\ProductSales\ProductSaleResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\EnforceFilamentPanelSession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RequireTwoStepSignIn;
use App\Http\Middleware\SetAppLocale;
use App\Models\CheckIn;
use App\Providers\Filament\Concerns\RegistersAdminStaffLoginRoute;
use App\Support\AppLocale;
use App\Support\Filament\InitialsAvatarProvider;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Filament panel provider for the main admin panel.
 */
class AdminPanelProvider extends PanelProvider
{
    use RegistersAdminStaffLoginRoute;

    public function boot(): void
    {
        $this->registerAdminStaffLoginRoute();
    }

    /**
     * Configure the panel.
     */
    public function panel(Panel $panel): Panel
    {
        return $this->basePanel($panel)
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $this->buildNavigation($builder, 'admin'));
    }

    /**
     * Shared Filament panel options for admin and office panels.
     */
    protected function sharedPanel(Panel $panel): Panel
    {
        return $panel
            ->passwordReset()
            ->profile(TwoStepSettings::class)
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->brandName('Julius Fitness Gym')
                    ->recoverable(),
            ], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireTwoStepSignIn::class)
            ->brandName('Julius Fitness Gym')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->unsavedChangesAlerts()
            ->colors($this->colors())
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Dark)
            ->sidebarWidth('16rem')
            ->bootUsing(fn (): string => AppLocale::apply())
            ->middleware([SetAppLocale::class], isPersistent: true)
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
            // Only middleware that is safe to run again on Livewire updates may be
            // persistent. Replaying the cookie and session middleware there issues a
            // new session id and signs the user out.
            ->middleware([EnforceFilamentPanelSession::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                RequirePasswordChange::class,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): View => view('filament.staff-app.head'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Filament::auth()->check() ? view('filament.staff-app.dialog')->render() : '',
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_PAGE_START,
                fn (): View => view('filament.auth.team-banner'),
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.auth.team-footer'),
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                fn (): HtmlString => new HtmlString(
                    Blade::render('<x-filament.admin-guide-banner />')
                ),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): View => view('filament.components.panel-switch'),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): HtmlString => new HtmlString(
                    // The subscription-expiry bell links to the subscription
                    // resource, which only exists on the admin panel. Employees
                    // (office panel) don't manage subscriptions, so it is omitted
                    // there to avoid a RouteNotFoundException.
                    (filament()->getCurrentPanel()?->getId() === 'office'
                        ? ''
                        : Blade::render('@livewire(\App\Filament\Livewire\SubscriptionExpirationNotifications::class, [], key(\'subscription-expiration-notifications\'))')).
                    Blade::render('@livewire(\App\Filament\Livewire\LocaleSwitcher::class, [], key(\'locale-switcher\'))')
                ),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(Blade::render(
                    '@vite(\'resources/js/barcode-scanner.js\')<div id="barcode-scanner-labels" hidden data-hint="{{ __(\'app.products.scan_hint\') }}" data-close="{{ __(\'app.products.close\') }}" data-error="{{ __(\'app.products.camera_error\') }}"></div>'
                )),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Filament::auth()->user()?->can('viewAny', CheckIn::class)
                    ? view('filament.desk-scanner')->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(
                    filament()->getCurrentPanel()?->getId() === 'admin'
                        ? Blade::render('@livewire(\App\Filament\Livewire\SidebarQuickActions::class, [], key(\'sidebar-quick-actions\'))')
                        : ''
                ),
            );
    }

    /**
     * Configure the admin panel.
     */
    protected function basePanel(Panel $panel): Panel
    {
        // ->login() is intentionally omitted: Filament would register /admin/login.
        // Staff authenticate at /staff/login (see RegistersAdminStaffLoginRoute).
        return $this->sharedPanel($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                ForcePasswordChange::class,
                Dashboard::class,
                Settings::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->plugins($this->shieldPlugins());
    }

    /**
     * @return array<int, mixed>
     */
    protected function shieldPlugins(): array
    {
        return [
            FilamentShieldPlugin::make()
                ->navigationIcon(fn (): null => null)
                ->activeNavigationIcon(fn (): null => null),
        ];
    }

    /**
     * Build grouped navigation for the admin panel.
     *
     * Administrators (super_admin / owner) see all groups including
     * Administration and Expenses. Other users only see operational sections
     * with non-empty groups (empty groups are omitted).
     */
    protected function buildNavigation(NavigationBuilder $builder, string $panel = 'admin'): NavigationBuilder
    {
        $isAdmin = auth()->user()?->isAdministrator() ?? false;

        $sales = [
            ...EnquiryResource::getNavigationItems(),
            ...FollowUpResource::getNavigationItems(),
        ];

        $billing = [
            ...InvoiceResource::getNavigationItems(),
            ...($isAdmin ? ExpenseResource::getNavigationItems() : []),
            ...($isAdmin ? [
                NavigationItem::make('close-day')
                    ->label(fn (): string => __('app.closing.title'))
                    ->url(fn (): string => CloseDay::getUrl(panel: 'office')),
                ...DayClosingResource::getNavigationItems(),
            ] : []),
        ];

        $memberships = [
            ...MemberResource::getNavigationItems(),
            ...PlanResource::getNavigationItems(),
            ...ServiceResource::getNavigationItems(),
            ...SubscriptionResource::getNavigationItems(),
            ...CheckInResource::getNavigationItems(),
        ];

        $products = $isAdmin
            ? [
                NavigationItem::make('sell-products')
                    ->label(fn (): string => __('app.products.sell'))
                    ->url(fn (): string => SellProducts::getUrl(panel: 'office')),
                ...ProductResource::getNavigationItems(),
                ...ProductSaleResource::getNavigationItems(),
                ...StockMovementResource::getNavigationItems(),
            ]
            : [];

        $groups = array_values(array_filter([
            $this->makeNavigationGroup(
                __('app.navigation.quick_actions'),
                'heroicon-o-bolt',
                $this->quickActionsNavigationItems(),
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.sales'),
                'heroicon-o-shopping-cart',
                $sales,
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.memberships'),
                'heroicon-o-user-group',
                $memberships,
            ),
            $this->makeNavigationGroup(
                __('app.products.plural'),
                'heroicon-o-shopping-bag',
                $products,
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.billing'),
                'heroicon-o-document-text',
                $billing,
            ),
            $isAdmin
                ? $this->makeNavigationGroup(
                    __('app.navigation.groups.administration'),
                    'heroicon-o-wrench-screwdriver',
                    [
                        ...Settings::getNavigationItems(),
                        ...UserResource::getNavigationItems(),
                        ...RoleResource::getNavigationItems(),
                    ],
                )
                : null,
        ]));

        return $builder
            ->groups($groups)
            ->item(
                NavigationItem::make(__('app.navigation.dashboard'))
                    ->icon('heroicon-o-chart-bar')
                    ->url(fn (): string => $panel === 'office'
                        ? OfficeDashboard::getUrl()
                        : Dashboard::getUrl())
                    ->isActiveWhen(fn (): bool => $panel === 'office'
                        ? request()->routeIs('filament.office.pages.dashboard')
                        : request()->routeIs('filament.admin.pages.dashboard'))
            );
    }

    /**
     * @return array<int, NavigationItem>
     */
    protected function quickActionsNavigationItems(): array
    {
        return [
            $this->quickActionModalNavigationItem(__('app.dashboard.quick_actions.new_member'), 'new_member'),
            $this->quickActionModalNavigationItem(__('app.dashboard.quick_actions.manual_checkin'), 'manual_checkin'),
            NavigationItem::make(__('app.dashboard.quick_actions.new_lead'))
                ->url(fn (): string => EnquiryResource::getUrl('create'))
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.enquiries.create')),
        ];
    }

    protected function quickActionModalNavigationItem(string $label, string $action): NavigationItem
    {
        return NavigationItem::make($label)
            ->url('#')
            ->extraAttributes([
                'x-on:click.capture.prevent' => "\$dispatch('open-dashboard-quick-action', { action: '{$action}' })",
            ])
            ->isActiveWhen(fn (): bool => false);
    }

    /**
     * @param  array<int, NavigationItem>  $items
     * @return array<int, NavigationItem>
     */
    protected function visibleNavigationItems(array $items): array
    {
        return array_values(array_filter(
            $items,
            fn (NavigationItem $item): bool => $item->isVisible(),
        ));
    }

    /**
     * @param  array<int, NavigationItem>  $items
     */
    protected function makeNavigationGroup(string $label, string $icon, array $items, bool $collapsed = false): ?NavigationGroup
    {
        $items = $this->visibleNavigationItems($items);

        if ($items === []) {
            return null;
        }

        return NavigationGroup::make($label)
            ->icon($icon)
            ->items($items)
            ->collapsed($collapsed);
    }

    /**
     * Panel color palette.
     *
     * @return array<string, mixed>
     */
    protected function colors(): array
    {
        return [
            'primary' => [
                50 => '#fff5f0',
                100 => '#ffe8dc',
                200 => '#ffd0bc',
                300 => '#ffb199',
                400 => '#ff8a66',
                500 => '#ff5a1f',
                600 => '#e84e15',
                700 => '#c43f10',
                800 => '#9a3210',
                900 => '#7a2a0e',
                950 => '#421408',
            ],
            'danger' => Color::Rose,
            'gray' => Color::Neutral,
            'info' => Color::Blue,
            'success' => Color::Emerald,
            'warning' => Color::Orange,
        ];
    }
}
