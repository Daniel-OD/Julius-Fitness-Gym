<?php

use App\Contracts\SettingsRepository;
use App\Helpers\Helpers;
use App\Jobs\SendGraceEntryNotification;
use App\Jobs\SendNewMemberNotification;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

function useAdminEmailLocale(?string $locale): void
{
    Helpers::setTestSettingsOverride([
        'general' => array_filter([
            'admin_email' => 'admin@example.com',
            'gym_name' => 'Sala Test',
            'locale' => $locale,
        ]),
    ]);
}

function lastAdminEmail(): Email
{
    $sent = Mail::mailer()->getSymfonyTransport()->messages()->last();

    return $sent->getOriginalMessage();
}

function goldPlan(): Plan
{
    return Plan::query()->firstWhere('name', 'Gold & Spa') ?? Plan::factory()->create(['name' => 'Gold & Spa']);
}

function sendNewMemberEmail(): Email
{
    $member = Member::factory()->create(['name' => 'Ana <Pop>', 'email' => 'ana@example.test', 'contact' => '0700000000']);
    $plan = goldPlan();

    new SendNewMemberNotification($member->id, $plan->id)->handle(app(SettingsRepository::class));

    return lastAdminEmail();
}

function sendGraceEntryEmail(): Email
{
    $member = Member::factory()->create(['name' => 'Ana <Pop>', 'code' => 'M-1']);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => goldPlan()->id,
        'start_date' => '2026-04-10',
        'end_date' => '2026-05-10',
        'status' => 'expired',
    ]);
    $checkIn = CheckIn::factory()->graceEntry()->create([
        'member_id' => $member->id,
        'checked_in_at' => Carbon::parse('2026-05-20 12:00:00'),
        'checked_out_at' => null,
    ]);

    new SendGraceEntryNotification($checkIn->id)->handle(app(SettingsRepository::class));

    return lastAdminEmail();
}

function readableText(Email $email): string
{
    return (string) preg_replace('/\s+/', ' ', strip_tags((string) $email->getHtmlBody()));
}

it('sends the new member email in Romanian', function (?string $locale): void {
    useAdminEmailLocale($locale);
    app()->setLocale('en');

    $email = sendNewMemberEmail();

    expect($email->getSubject())->toBe('Înregistrare nouă — Sala Test')
        ->and(readableText($email))
        ->toContain('Salut, Membru nou: Ana &lt;Pop&gt;, ana@example.test, 0700000000. Plan ales: Gold &amp; Spa.')
        ->toContain('Nume Ana', 'Email ana@example.test', 'Telefon 0700000000', 'Plan ales Gold');
})->with(['Romanian in the settings' => 'ro', 'no language in the settings' => null, 'unsupported language' => 'xx']);

it('sends the new member email in English', function (): void {
    useAdminEmailLocale('en');
    app()->setLocale('ro');

    $email = sendNewMemberEmail();

    expect($email->getSubject())->toBe('New registration — Sala Test')
        ->and(readableText($email))
        ->toContain('Hi, New member: Ana &lt;Pop&gt;, ana@example.test, 0700000000. Chosen plan: Gold &amp; Spa.')
        ->toContain('Name Ana', 'Email ana@example.test', 'Phone 0700000000', 'Chosen plan Gold')
        ->not->toContain('Salut')->not->toContain('Membru')->not->toContain('Plan ales')
        ->not->toContain('Nume')->not->toContain('Telefon');
});

it('sends the grace entry email in Romanian', function (?string $locale): void {
    useAdminEmailLocale($locale);
    app()->setLocale('en');

    $email = sendGraceEntryEmail();

    expect($email->getSubject())->toBe('Intrare cu abonament expirat — Sala Test')
        ->and(readableText($email))
        ->toContain('Salut, Ana &lt;Pop&gt; a intrat în sală cu abonamentul expirat. I s-a permis o singură intrare de grație — la următoarea scanare accesul va fi blocat până la reînnoirea abonamentului.')
        ->toContain('Membru Ana &lt;Pop&gt; (M-1)', 'Ultimul plan Gold', 'Expirat la 10 mai 2026', 'Scanat la 20 mai 2026');
})->with(['Romanian in the settings' => 'ro', 'no language in the settings' => null, 'unsupported language' => 'xx']);

it('sends the grace entry email in English', function (): void {
    useAdminEmailLocale('en');
    app()->setLocale('ro');

    $email = sendGraceEntryEmail();

    expect($email->getSubject())->toBe('Entry with an expired subscription — Sala Test')
        ->and(readableText($email))
        ->toContain('Hi, Ana &lt;Pop&gt; entered the gym with an expired subscription. A single grace entry was allowed — the next scan will be blocked until the subscription is renewed.')
        ->toContain('Member Ana &lt;Pop&gt; (M-1)', 'Last plan Gold', 'Expired on 10 May 2026', 'Scanned at 20 May 2026')
        ->not->toContain('Salut')->not->toContain('Membru')->not->toContain('Ultimul')
        ->not->toContain('Expirat')->not->toContain('Scanat');
});

it('leaves the application language as it was', function (string $current, string $setting): void {
    useAdminEmailLocale($setting);
    app()->setLocale($current);
    Carbon::setLocale($current);

    sendNewMemberEmail();
    sendGraceEntryEmail();

    expect(app()->getLocale())->toBe($current)
        ->and(Carbon::getLocale())->toBe($current);
})->with([['en', 'ro'], ['ro', 'en']]);
