<?php

it('redirects to github asking for the email scope', function (): void {
    config()->set('services.github', [
        'client_id' => 'test-client',
        'client_secret' => 'test-secret',
        'redirect' => 'http://localhost/auth/github/callback',
    ]);

    $location = (string) $this->get('/auth/github/redirect')->assertRedirect()->headers->get('Location');

    expect($location)->toStartWith('https://github.com/login/oauth/authorize')
        ->and(urldecode($location))->toContain('user:email');
});
