<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('limits pages to code from this site', function (string $path): void {
    $policy = (string) $this->get($path)->assertOk()->headers->get('Content-Security-Policy');

    expect($policy)
        ->toContain("script-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'");
})->with(['/', '/confidentialitate', '/staff/login', '/member/login']);

it('does not send the source code address with each page', function (): void {
    $response = $this->get('/confidentialitate')->assertOk();

    expect((string) $response->headers)->not->toContain('github.com');
});
