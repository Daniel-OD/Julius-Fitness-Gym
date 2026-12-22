<?php

use App\Helpers\Helpers;
use App\Support\Modules;
use Illuminate\Support\Facades\Schedule;

Schedule::command('gym:invoices --mark-overdue')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('gym:subscriptions')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('gym:subscription-expiry-notifications')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('gym:staff-attendance')->dailyAt('00:15')->withoutOverlapping()->when(fn (): bool => Modules::enabled('hr'));
Schedule::command('gym:payroll --generate-previous')->monthlyOn(1, '01:00')->withoutOverlapping()->when(fn (): bool => Modules::enabled('hr'));
Schedule::command('gym:birthday-whatsapp')->dailyAt('09:30')->withoutOverlapping();

// Daily backup — runs only when backup is enabled and trigger includes end-of-day
(function (): void {
    $backup = is_array($s = Helpers::getSettings()['backup'] ?? null) ? $s : [];

    if (empty($backup['enabled'])) {
        return;
    }

    if (! in_array($backup['trigger'] ?? '', ['end_of_day', 'both'], true)) {
        return;
    }

    $time = preg_match('/^\d{2}:\d{2}$/', (string) ($backup['end_of_day_time'] ?? ''))
        ? $backup['end_of_day_time']
        : '22:00';

    Schedule::command('app:backup', ['--trigger' => 'end_of_day'])->dailyAt($time)->withoutOverlapping();
})();
