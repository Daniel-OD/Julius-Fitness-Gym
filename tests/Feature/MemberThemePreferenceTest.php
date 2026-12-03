<?php

use App\Models\Member;
use App\Models\Subscription;

it('follows the device colour scheme in the member portal until a theme is chosen', function (): void {
    $this->get(route('member.login'))
        ->assertOk()
        ->assertSee("matchMedia('(prefers-color-scheme: dark)')", false)
        ->assertSee("stored ? stored === 'dark' : device.matches", false)
        ->assertSee('data-theme-toggle', false);

    $member = Member::factory()->create(['password' => 'secret', 'email_verified_at' => now()]);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addMonth()->toDateString(),
        'status' => 'ongoing',
    ]);

    $this->actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee("matchMedia('(prefers-color-scheme: dark)')", false)
        ->assertSee('data-theme-toggle', false);
});

it('keeps the public site dark by default', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee("stored !== 'light'", false)
        ->assertDontSee('device.matches', false);
});
