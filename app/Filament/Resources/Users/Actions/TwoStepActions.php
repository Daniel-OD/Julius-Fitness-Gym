<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use App\Services\Auth\TwoStepAdministration;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * How an administrator helps a colleague with the code app. Each one asks for the
 * administrator's own password, and none of them shows anybody's codes.
 */
class TwoStepActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::action('reset', 'heroicon-o-arrow-path', 'warning')
                ->visible(fn (User $record): bool => self::manages($record) && $record->hasTwoStepSignIn())
                ->action(self::run('reset', fn (TwoStepAdministration $service, User $record, User $actor) => $service->reset($record, $actor))),
            self::action('disable', 'heroicon-o-shield-exclamation', 'danger', [
                Select::make('for')
                    ->label(__('app.two_step.disable_for'))
                    ->options([
                        '1' => __('app.two_step.for_day'),
                        '7' => __('app.two_step.for_week'),
                        '30' => __('app.two_step.for_month'),
                        'ever' => __('app.two_step.for_ever'),
                    ])
                    ->default('1')
                    ->selectablePlaceholder(false)
                    ->required(),
            ])
                ->visible(fn (User $record): bool => self::manages($record) && ! $record->isTwoStepExempt())
                ->action(self::run('disable', fn (TwoStepAdministration $service, User $record, User $actor, array $data) => $service->disable(
                    $record,
                    $actor,
                    $data['for'] === 'ever' ? null : now()->addDays((int) $data['for']),
                ))),
            self::action('enable', 'heroicon-o-shield-check', 'success')
                ->visible(fn (User $record): bool => self::manages($record) && $record->isTwoStepExempt())
                ->action(self::run('enable', fn (TwoStepAdministration $service, User $record, User $actor) => $service->enable($record, $actor))),
            self::action('sign_out', 'heroicon-o-arrow-right-start-on-rectangle', 'gray')
                ->visible(fn (User $record): bool => self::manages($record))
                ->action(self::run('sign_out', fn (TwoStepAdministration $service, User $record, User $actor) => $service->signOut($record, $actor))),
        ];
    }

    /**
     * @param  list<Select>  $fields
     */
    private static function action(string $name, string $icon, string $color, array $fields = []): Action
    {
        return Action::make($name.'_two_step')
            ->label(__('app.two_step.'.$name))
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->modalDescription(__('app.two_step.'.$name.'_confirm'))
            ->schema([
                ...$fields,
                TextInput::make('password')
                    ->label(__('app.two_step.password'))
                    ->password()
                    ->autocomplete('current-password')
                    ->currentPassword()
                    ->required(),
            ]);
    }

    private static function run(string $name, Closure $change): Closure
    {
        return function (User $record, array $data) use ($name, $change): void {
            /** @var User $actor */
            $actor = auth()->user();

            $change(app(TwoStepAdministration::class), $record, $actor, $data);

            Notification::make()->title(__('app.two_step.'.$name.'_done'))->success()->send();
        };
    }

    /**
     * Your own code app is handled from your profile, where the current code is asked for.
     */
    private static function manages(User $record): bool
    {
        $actor = auth()->user();

        return $actor instanceof User
            && $actor->isAdministrator()
            && ! $actor->is($record)
            && ! $record->isClientOnly()
            && $actor->can('update', $record);
    }
}
