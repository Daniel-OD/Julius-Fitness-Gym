<?php

namespace App\Providers\Filament;

use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Office\Pages\Dashboard as OfficeDashboard;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\LeaveCalendar;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\CheckIns\CheckInResource;
use App\Filament\Resources\ClassBookings\ClassBookingResource;
use App\Filament\Resources\ClassSchedules\ClassScheduleResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Filament\Resources\GymClasses\GymClassResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Leaves\LeaveResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\MemberWorkoutPlans\MemberWorkoutPlanResource;
use App\Filament\Resources\NutritionPlans\NutritionPlanResource;
use App\Filament\Resources\PayrollPeriods\PayrollPeriodResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\ProductCategories\ProductCategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\StaffProfiles\StaffProfileResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\WorkoutTemplates\WorkoutTemplateResource;
use App\Http\Middleware\EnforceFilamentPanelSession;
use App\Http\Middleware\Filament\Authenticate;
use App\Http\Middleware\Filament\AuthenticateSession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SetAppLocale;
use App\Providers\Filament\Concerns\RegistersAdminStaffLoginRoute;
use App\Support\AppLocale;
use App\Support\Modules;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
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
            ->brandName('Julius Fitness Gym')
            ->unsavedChangesAlerts()
            ->colors($this->colors())
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Dark)
            ->sidebarWidth('12rem')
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
                EnforceFilamentPanelSession::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                RequirePasswordChange::class,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): HtmlString => new HtmlString(
                    view('filament.auth.staff-login-links')->render()
                ),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                fn (): HtmlString => new HtmlString(
                    Blade::render('<x-filament.admin-guide-banner />')
                ),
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
            ...SaleResource::getNavigationItems(),
            ...ProductResource::getNavigationItems(),
            ...ProductCategoryResource::getNavigationItems(),
            ...StockMovementResource::getNavigationItems(),
            ...($isAdmin ? ExpenseResource::getNavigationItems() : []),
        ];

        $memberships = [
            ...MemberResource::getNavigationItems(),
            ...PlanResource::getNavigationItems(),
            ...ServiceResource::getNavigationItems(),
            ...SubscriptionResource::getNavigationItems(),
            ...CheckInResource::getNavigationItems(),
        ];

        $fitness = [
            ...ExerciseResource::getNavigationItems(),
            ...WorkoutTemplateResource::getNavigationItems(),
            ...MemberWorkoutPlanResource::getNavigationItems(),
            ...NutritionPlanResource::getNavigationItems(),
        ];

        $classes = [
            ...GymClassResource::getNavigationItems(),
            ...ClassScheduleResource::getNavigationItems(),
            ...ClassBookingResource::getNavigationItems(),
        ];

        $hr = [
            ...StaffProfileResource::getNavigationItems(),
            ...ShiftResource::getNavigationItems(),
            ...AttendanceResource::getNavigationItems(),
            ...LeaveResource::getNavigationItems(),
            ...LeaveCalendar::getNavigationItems(),
            ...PayrollPeriodResource::getNavigationItems(),
        ];

        $groups = array_values(array_filter([
            $panel === 'admin'
                ? $this->makeNavigationGroup(
                    __('app.navigation.quick_actions'),
                    'heroicon-o-bolt',
                    $this->quickActionsNavigationItems(),
                )
                : null,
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
                __('app.navigation.groups.billing'),
                'heroicon-o-document-text',
                $billing,
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.fitness'),
                'heroicon-o-fire',
                $fitness,
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.classes'),
                'heroicon-o-calendar',
                $classes,
            ),
            $this->makeNavigationGroup(
                __('app.navigation.groups.hr'),
                'heroicon-o-briefcase',
                $hr,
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
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.enquiries.create'))
                ->visible(fn (): bool => Modules::enabled('leads')),
            $this->quickActionModalNavigationItem(__('app.dashboard.quick_actions.new_sale'), 'new_sale')
                ->visible(fn (): bool => Modules::enabled('shop')),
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
            'gray' => Color::Gray,
            'info' => Color::Blue,
            'success' => Color::Emerald,
            'warning' => Color::Orange,
        ];
    }
}
