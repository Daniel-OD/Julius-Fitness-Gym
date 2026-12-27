<?php

use function Pest\Laravel\get;

it('has Romanian wording for the old password pages and the error pages', function () {
    expect(trans('Email Password Reset Link', [], 'ro'))->toBe('Trimite linkul')
        ->and(trans('Reset Password', [], 'ro'))->toBe('Schimbă parola')
        ->and(trans('Not Found', [], 'ro'))->toBe('Pagina nu există')
        ->and(trans('app.client_portal.title', [], 'ro'))->toBe('Contul meu');
});

it('opens the staff forgotten password page', function () {
    get('/forgot-password')->assertOk()->assertSee('min-h-11', false);
});

it('offers a way back from a page that does not exist', function () {
    get('/nu-exista')
        ->assertNotFound()
        ->assertSee(url('/'), false)
        ->assertSee('min-h-11', false);
});
