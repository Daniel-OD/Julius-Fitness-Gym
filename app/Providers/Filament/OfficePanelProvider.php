<?php

namespace App\Providers\Filament;

use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Auth\Login;
use App\Filament\Office\Pages\CloseDay;
use App\Filament\Office\Pages\Dashboard;
use App\Filament\Office\Pages\SellProducts;
use App\Filament\Resources\CheckIns\CheckInResource;
use App\Models\CheckIn;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Filament\Panel;

/**
 * Front-desk Filament panel for employees.
 *
 * Deliberately minimal: only the check-in resource and a dashboard with
 * check-in/out activity, expired subscriptions, the day's collections and the
 * desk actions (new member, sell a subscription, take a payment, sell products).
 * No financial reports, member/billing management, or settings are exposed —
 * resources are registered explicitly (not auto-discovered) so employees can
 * neither see nor reach management pages, even by direct URL.
 */
class OfficePanelProvider extends AdminPanelProvider
{
    #[\Override]
    public function panel(Panel $panel): Panel
    {
        return $this->sharedPanel($panel)
            ->login(Login::class)
            ->default(false)
            ->id('office')
            ->path('office')
            ->resources([
                CheckInResource::class,
            ])
            ->pages([
                ForcePasswordChange::class,
                Dashboard::class,
                SellProducts::class,
                CloseDay::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            // Shield plugin is intentionally omitted: it would expose the Roles
            // management resource. Permission enforcement still works through
            // policies (Gate), which are panel-independent.
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $this->buildOfficeNavigation($builder));
    }

    /**
     * Minimal front-desk navigation. The check-in list has no entry of its own: it
     * is reached from the manual check-in button on the dashboard.
     */
    protected function buildOfficeNavigation(NavigationBuilder $builder): NavigationBuilder
    {
        $items = $this->visibleNavigationItems([
            ...Dashboard::getNavigationItems(),
            ...(SellProducts::canAccess() ? SellProducts::getNavigationItems() : []),
            ...(CloseDay::canAccess() ? CloseDay::getNavigationItems() : []),
            NavigationItem::make('reception-scan')
                ->label(fn (): string => __('app.reception.open_scanner'))
                ->icon('heroicon-o-qr-code')
                ->url(fn (): string => route('reception.scan'), shouldOpenInNewTab: true)
                ->visible(fn (): bool => auth()->user()?->can('viewAny', CheckIn::class) ?? false),
            NavigationItem::make('kiosk')
                ->label(fn (): string => __('app.kiosk.nav'))
                ->icon('heroicon-o-device-tablet')
                ->url(fn (): string => route('reception.kiosk'))
                ->visible(fn (): bool => auth()->user()?->can('viewAny', CheckIn::class) ?? false),
        ]);

        return $builder->items($items);
    }
}
