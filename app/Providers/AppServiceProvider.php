<?php

namespace App\Providers;

use App\Contracts\SequenceRepository;
use App\Contracts\SettingsRepository;
use App\Http\Controllers\Auth\FilamentLogoutController;
use App\Http\Responses\Filament\LoginResponse;
use App\Services\JsonSequenceRepository;
use App\Services\JsonSettingsRepository;
use App\Support\FilamentSession;
use App\Support\MailConfigurator;
use App\Support\Studio;
use DateTimeInterface;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->singleton(SettingsRepository::class, JsonSettingsRepository::class);
        $this->app->singleton(SequenceRepository::class, JsonSequenceRepository::class);
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(LogoutController::class, FilamentLogoutController::class);
    }

    public function boot(): void
    {
        if (! $this->app->environment('local', 'testing')) {
            URL::forceHttps();
        }

        if (str_starts_with((string) config('app.url'), 'https://')) {
            config(['session.secure' => true]);
        }

        $this->ensureStorageDirectoriesExist();
        $this->configureMemberPhotoUrls();
        $this->configureLocalExecutionTimeLimit();
        $this->configureMailFromSettings();
        $this->configureDateDisplay();

        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'web') {
                FilamentSession::forget();
            }
        });

        View::share('studio', Studio::meta());

        AboutCommand::add('Studio', fn (): array => [
            'Author' => Studio::author(),
            'Signature' => Studio::signature(),
            'Repository' => Studio::repository(),
            'Reference' => (string) config('studio.ref'),
        ]);
    }

    /**
     * The signature covers the path only, so links keep working behind a TLS proxy.
     */
    private function configureMemberPhotoUrls(): void
    {
        Storage::disk('member_photos')->buildTemporaryUrlsUsing(
            fn (string $path, DateTimeInterface $expiration): string => URL::temporarySignedRoute(
                'member-photos.show',
                $expiration,
                ['path' => $path],
                absolute: false,
            ),
        );
    }

    private function ensureStorageDirectoriesExist(): void
    {
        $directories = [
            storage_path('framework/views'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('logs'),
            storage_path('app/private'),
            storage_path('app/private/livewire-tmp'),
            storage_path('app/public'),
            storage_path('data'),
        ];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
        }
    }

    /**
     * Local `php artisan serve` on Windows often uses max_execution_time=30,
     * which is too low for the analytics-heavy admin dashboard first load.
     */
    private function configureLocalExecutionTimeLimit(): void
    {
        if ($this->app->runningInConsole() || ! $this->app->environment('local')) {
            return;
        }

        @ini_set('max_execution_time', '120');
        @set_time_limit(120);
    }

    private function configureMailFromSettings(): void
    {
        if ($this->app->runningUnitTests()) {
            return;
        }

        try {
            MailConfigurator::apply();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Show dates as day, month name, year, which reads the same way in Romanian and English.
     * Date fields show 27.12.2026: a browser's own date field follows the browser's language instead.
     */
    private function configureDateDisplay(): void
    {
        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker
            ->native(false)
            ->displayFormat('d.m.Y H:i')
            ->seconds(false)
            ->firstDayOfWeek(1));

        DatePicker::configureUsing(fn (DatePicker $picker) => $picker
            ->native(false)
            ->displayFormat('d.m.Y')
            ->firstDayOfWeek(1));

        // Romanian headings are not written in title case ("Mișcări de stoc").
        Resource::titleCaseModelLabel(false);

        Table::configureUsing(fn (Table $table) => $table
            ->emptyStateHeading(fn (): string => __('app.empty.table'))
            ->defaultDateDisplayFormat('d M Y')
            ->defaultDateTimeDisplayFormat('d M Y H:i'));

        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat('d M Y')
            ->defaultDateTimeDisplayFormat('d M Y H:i'));
    }
}
