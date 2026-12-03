<?php

namespace App\Providers\Filament;

use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Auth\Login;
use App\Filament\Office\Pages\Dashboard;
use App\Filament\Office\Pages\MyAttendance;
use App\Filament\Office\Pages\MyPayslips;
use App\Filament\Office\Pages\RequestLeave;
use App\Filament\Resources\CheckIns\CheckInResource;
use App\Filament\Widgets\Office\OfficeExpiredSubscriptionsWidget;
use App\Filament\Widgets\Office\OfficeExpiringSoonWidget;
use App\Filament\Widgets\Office\OfficePresentNowWidget;
use App\Filament\Widgets\Office\OfficeTodayStatsWidget;
use App\Models\CheckIn;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Filament\Panel;

/**
 * Front-desk Filament panel for employees.
 *
 * Deliberately minimal: only the check-in resource and a dashboard limited to
 * check-in/out activity, expired subscriptions, and the day's collections.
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
                MyAttendance::class,
                RequestLeave::class,
                MyPayslips::class,
            ])
            ->widgets([
                OfficeTodayStatsWidget::class,
                OfficePresentNowWidget::class,
                OfficeExpiringSoonWidget::class,
                OfficeExpiredSubscriptionsWidget::class,
            ])
            // Shield plugin is intentionally omitted: it would expose the Roles
            // management resource. Permission enforcement still works through
            // policies (Gate), which are panel-independent.
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $this->buildOfficeNavigation($builder));
    }

    /**
     * Minimal front-desk navigation: dashboard, check-ins and the scan panel.
     */
    protected function buildOfficeNavigation(NavigationBuilder $builder): NavigationBuilder
    {
        $items = $this->visibleNavigationItems([
            ...Dashboard::getNavigationItems(),
            ...CheckInResource::getNavigationItems(),
            ...MyAttendance::getNavigationItems(),
            ...RequestLeave::getNavigationItems(),
            ...MyPayslips::getNavigationItems(),
            NavigationItem::make('reception-scan')
                ->label(fn (): string => __('app.reception.open_scanner'))
                ->icon('heroicon-o-qr-code')
                ->url(fn (): string => route('reception.scan'), shouldOpenInNewTab: true)
                ->visible(fn (): bool => auth()->user()?->can('viewAny', CheckIn::class) ?? false),
        ]);

        return $builder->items($items);
    }
}
