<?php

use App\Models\Member;
use App\Models\Subscription;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('lets a visitor show the password on the sign in and register forms', function () {
    get(route('member.login'))
        ->assertOk()
        ->assertSee('aria-controls="login-password"', false)
        ->assertSee('aria-controls="register-password"', false)
        ->assertSee('aria-controls="register-password-confirmation"', false);
});

it('shows the entry code first and keeps the password link reachable on phones', function () {
    $member = Member::factory()->create(['email_verified_at' => now()]);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'status' => 'ongoing',
        'start_date' => now()->subDay(),
        'end_date' => now()->addMonth(),
    ]);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('order-first', false)
        ->assertSee(route('member.password.edit'));
});

it('titles the password screen after what it does', function () {
    actingAs(Member::factory()->create(['email_verified_at' => now()]), 'member')
        ->get(route('member.password.edit'))
        ->assertOk()
        ->assertSeeText(__('app.member_portal.change_password_link'))
        ->assertSee('aria-controls="current_password"', false);
});
