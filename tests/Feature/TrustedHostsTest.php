<?php

beforeEach(function (): void {
    config(['app.url' => 'https://gym.example.test', 'app.trusted_hosts' => 'alt.example.test, 192.168.1.50:8080']);
});

it('rejects a request for an unknown host', function (string $host): void {
    $this->get("http://{$host}/")->assertBadRequest();
})->with(['evil.test', 'gym.example.test.evil.test', 'sub.gym.example.test', 'gymXexample.test']);

it('rejects a forged forwarded host', function (): void {
    $this->get('http://gym.example.test/', ['X-Forwarded-Host' => 'evil.test'])->assertBadRequest();
});

it('accepts the APP_URL host, listed hosts and loopback', function (string $host): void {
    $this->get("http://{$host}/up")->assertOk();
})->with(['gym.example.test', 'alt.example.test', '192.168.1.50', 'localhost', '127.0.0.1']);

it('answers the deploy health check sent from loopback with the APP_URL host', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'gym.example.test'])
        ->get('/up')
        ->assertOk();
});

it('builds links on the accepted host being visited', function (): void {
    $this->get('http://alt.example.test/')
        ->assertOk()
        ->assertSee('http://alt.example.test/member/login', false)
        ->assertDontSee('evil.test');
});
