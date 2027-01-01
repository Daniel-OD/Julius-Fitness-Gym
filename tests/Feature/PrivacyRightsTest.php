<?php

use App\Models\CheckIn;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Members\MemberPersonalData;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('publishes the privacy policy and links it from the home and sign-up pages', function (): void {
    get(route('privacy'))->assertOk()
        ->assertSee('J2016000080315')
        ->assertSee('Supraveghere video')
        ->assertDontSee('sănătate');
    get(route('home'))->assertOk()->assertSee(route('privacy'));
    get(route('member.register'))->assertOk()->assertSee(route('privacy'));
});

it('asks a visitor to sign in before showing member data', function (): void {
    get(route('member.data.download'))->assertRedirect();
});

it('gives members a copy of their own data only', function (): void {
    $member = Member::factory()->create();
    $subscription = Subscription::factory()->for($member)->create();
    CheckIn::factory()->create(['member_id' => $member->id, 'subscription_id' => $subscription->id]);
    $other = Member::factory()->create();

    actingAs($member, 'member')->get(route('member.data'))->assertOk();

    $response = actingAs($member, 'member')->get(route('member.data.download'))->assertOk()->assertDownload('datele-mele.json');
    $content = $response->streamedContent();
    $data = json_decode($content, true);

    expect($data['profil']['email'])->toBe($member->email)
        ->and($data['abonamente'])->toHaveCount(1)
        ->and($data['intrari_in_sala'])->toHaveCount(1)
        ->and($content)->not->toContain($other->email)
        ->and($content)->not->toContain('remember_token');
});

it('records and cancels an erasure request, only with the right password', function (): void {
    $member = Member::factory()->create(['password' => 'secret-password']);
    actingAs($member, 'member');

    $this->post(route('member.data.deletion'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    expect($member->fresh()->deletion_requested_at)->toBeNull();

    $this->post(route('member.data.deletion'), ['current_password' => 'secret-password'])->assertRedirect(route('member.data'));
    expect($member->fresh()->deletion_requested_at)->not->toBeNull();

    $this->delete(route('member.data.deletion.cancel'))->assertRedirect(route('member.data'));
    expect($member->fresh()->deletion_requested_at)->toBeNull();
});

it('deletes a member without invoices for good, with their client login', function (): void {
    Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('client');
    $member = Member::factory()->create();
    $member->user()->associate($user);
    $member->save();

    app(MemberPersonalData::class)->erase($member);

    expect(Member::withTrashed()->find($member->id))->toBeNull()
        ->and(User::query()->whereKey($user->id)->exists())->toBeFalse();
});

it('keeps a staff login when its member data is erased', function (): void {
    $staff = adminPanelUser();
    $invoice = Invoice::factory()->create();
    $member = $invoice->subscription->member;
    $member->user()->associate($staff);
    $member->forceFill(['deletion_requested_at' => now()])->save();

    app(MemberPersonalData::class)->erase($member);

    expect(User::query()->whereKey($staff->id)->exists())->toBeTrue()
        ->and(Member::withTrashed()->findOrFail($member->id)->deletion_requested_at)->toBeNull();
});
