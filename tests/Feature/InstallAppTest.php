<?php

use App\Enums\Status;
use App\Models\Member;
use App\Models\Subscription;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('ships a manifest that opens the member portal with icons that exist', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['start_url'])->toBe(route('member.dashboard', absolute: false))
        ->and($manifest['scope'])->toBe('/member/')
        ->and($manifest['display'])->toBe('standalone');

    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path($icon['src']));

        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

it('offers installation on the public home page', function () {
    get('/')
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('images/app/apple-touch-icon.png', false)
        ->assertSee('data-install-app-button', false);
});

it('offers installation to a logged-in member', function () {
    $member = Member::factory()->create();
    $member->forceFill(['email_verified_at' => now()])->save();

    Subscription::factory()->create([
        'member_id' => $member->id,
        'start_date' => today()->subDay()->toDateString(),
        'end_date' => today()->addMonth()->toDateString(),
        'status' => Status::Ongoing,
    ]);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee(__('public.install.button'))
        ->assertSee('data-install-app-button', false);
});
