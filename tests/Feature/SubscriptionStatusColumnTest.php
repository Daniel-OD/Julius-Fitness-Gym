<?php

use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

it('lets the database store every newer subscription status', function (string $status): void {
    $subscription = Subscription::factory()->create();

    DB::table('subscriptions')->where('id', $subscription->id)->update(['status' => $status]);

    expect(DB::table('subscriptions')->where('id', $subscription->id)->value('status'))->toBe($status);
})->with(['pending_payment', 'cancelled']);
