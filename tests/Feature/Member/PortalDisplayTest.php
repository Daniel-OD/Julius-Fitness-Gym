<?php

use App\Models\Member;
use App\Support\Billing\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps the decimals of an amount that has them', function (): void {
    expect(Currency::format(399.99, 'RON'))->toContain('399.99')
        ->and(Currency::format(150, 'RON'))->toContain('150')->not->toContain('.00')
        ->and(Currency::format(null, 'RON'))->toContain('0');
});

it('groups past days so that today stays outside the collapsed block', function (): void {
    $this->travelTo(now()->startOfWeek(0)->addDays(5)->setTime(9, 0));
    $member = Member::factory()->create(['email_verified_at' => now()]);

    $html = $this->actingAs($member, 'member')->get(route('member.classes.index'))->assertOk()->getContent();

    expect(substr_count($html, 'group/past"'))->toBe(1)
        ->and(substr_count($html, '<details'))->toBe(substr_count($html, '</details>'));
});
