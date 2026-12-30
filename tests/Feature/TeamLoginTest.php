<?php

use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('stays on the team login with the email kept after a wrong password', function (string $panel): void {
    Filament::setCurrentPanel(Filament::getPanel($panel));
    $staff = User::factory()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $staff->email, 'password' => 'gresita'])
        ->call('authenticate')
        ->assertHasFormErrors(['email'])
        ->assertNoRedirect()
        ->assertFormSet(['email' => $staff->email]);

    assertGuest('web');
})->with(['admin', 'office']);

it('looks like the team login and links to the member one', function (string $url): void {
    app()->setLocale('ro');

    get($url)
        ->assertOk()
        ->assertSee('jf-team-banner')
        ->assertSee(__('app.team_login.title'))
        ->assertSee(route('member.login'))
        ->assertDontSee(route('member.register'));
})->with(['/staff/login', '/office/login']);

it('keeps the team login off the member login', function (): void {
    get(route('member.login'))
        ->assertOk()
        ->assertDontSee(route('filament.admin.auth.login'))
        ->assertDontSee('jf-team-banner');
});
