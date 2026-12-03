<?php

use App\Contracts\SettingsRepository;
use App\Models\Member;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;

it('reports a rejected message instead of throwing', function (string $provider): void {
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['error' => 'rejected'], 400)]);

    $member = Member::factory()->create(['contact' => '0712345678']);

    $settings = ['notifications' => ['whatsapp' => [
        'enabled' => true,
        'provider' => $provider,
        'api_key' => 'key',
        'api_secret' => 'secret',
        'account_sid' => 'sid',
        'phone_number_id' => '40700000000',
        'templates' => ['welcome' => 'welcome'],
    ]]];

    $this->mock(SettingsRepository::class)->shouldReceive('get')->andReturn($settings);

    expect(app(WhatsAppService::class)->sendWelcome($member))->toBeFalse();
})->with(['meta', 'twilio', 'vonage']);
