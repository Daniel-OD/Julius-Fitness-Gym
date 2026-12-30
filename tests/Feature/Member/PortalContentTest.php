<?php

use App\Enums\Status;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;

use function Pest\Laravel\actingAs;

function verifiedPortalMember(): Member
{
    $member = Member::factory()->create();
    $member->forceFill(['email_verified_at' => now()])->save();

    return $member;
}

function memberSubscription(Member $member, string $planName, int $startsIn, int $endsIn, Status $status = Status::Ongoing): Subscription
{
    return Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create(['name' => $planName, 'status' => 'active'])->id,
        'start_date' => today()->addDays($startsIn)->toDateString(),
        'end_date' => today()->addDays($endsIn)->toDateString(),
        'status' => $status,
    ]);
}

function memberInvoice(Member $member, string $number): Invoice
{
    return Invoice::factory()->issued()->create([
        'subscription_id' => memberSubscription($member, "Plan {$number}", -1, 29)->id,
        'number' => $number,
        'date' => today()->toDateString(),
        'due_date' => today()->addWeek()->toDateString(),
        'subscription_fee' => 150,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 0,
    ]);
}

it('shows the days left on the current subscription', function (): void {
    $member = verifiedPortalMember();
    memberSubscription($member, 'Monthly Gold', -10, 20);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertViewHas('daysRemaining', 20)
        ->assertViewHas('subscriptionBadgeTone', 'green');
});

it('colours the badge by how close the subscription is to expiring', function (int $daysLeft, string $tone): void {
    $member = verifiedPortalMember();
    memberSubscription($member, 'Monthly', -10, $daysLeft);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertViewHas('subscriptionBadgeTone', $tone);
})->with([[8, 'green'], [7, 'orange'], [3, 'orange'], [2, 'red'], [0, 'red']]);

it('does not present a past, future or cancelled subscription as active', function (int $startsIn, int $endsIn, Status $status): void {
    $member = verifiedPortalMember();
    memberSubscription($member, 'Old Plan', $startsIn, $endsIn, $status);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertViewHas('activeSubscription', null)
        ->assertSee(__('app.member_portal.no_active_subscription'));
})->with([
    'expired' => [-60, -30, Status::Expired],
    'upcoming' => [10, 40, Status::Upcoming],
    'cancelled' => [-10, 20, Status::Cancelled],
]);

it('lists only the invoices of the signed in member', function (): void {
    $member = verifiedPortalMember();
    memberInvoice($member, 'INV-MINE');
    memberInvoice(verifiedPortalMember(), 'INV-OTHER');

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertSee('INV-MINE')
        ->assertDontSee('INV-OTHER');
});

it('lets a member download their own invoice as a pdf', function (): void {
    $member = verifiedPortalMember();
    $invoice = memberInvoice($member, 'INV-OWN');

    $response = actingAs($member, 'member')->get(route('member.invoices.pdf', $invoice));

    $response->assertSuccessful()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('forbids downloading the invoice of another member', function (): void {
    $invoice = memberInvoice(verifiedPortalMember(), 'INV-THEIRS');

    actingAs(verifiedPortalMember(), 'member')
        ->get(route('member.invoices.pdf', $invoice))
        ->assertForbidden();
});

it('shows and downloads the member qr code', function (): void {
    $member = verifiedPortalMember();

    actingAs($member, 'member')->get(route('member.qr.show'))->assertSuccessful()->assertSee('<svg', false);

    $download = actingAs($member, 'member')->get(route('member.qr.download'));

    $download->assertSuccessful()->assertHeader('Content-Type', 'image/svg+xml');
    expect($download->headers->get('Content-Disposition'))->toContain("member-{$member->code}-qr.svg");
});
