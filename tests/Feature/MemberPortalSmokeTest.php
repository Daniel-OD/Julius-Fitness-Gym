<?php

use App\Enums\BookingStatus;
use App\Models\CheckIn;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\FoodItem;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\NutritionPlan;
use App\Models\Plan;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\Subscription;
use App\Services\Fitness\WorkoutPlanAssignmentService;
use App\Support\Invoices\InvoiceDocument;
use Illuminate\Support\Collection;

function portalMember(): Member
{
    $member = Member::factory()->create(['email_verified_at' => now(), 'password' => 'Secret-Pass-1', 'status' => 'active']);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create(['status' => 'active'])->id,
        'start_date' => now()->subDay(),
        'end_date' => now()->addMonth(),
        'status' => 'ongoing',
    ]);

    return $member;
}

it('renders every member portal page with data', function (): void {
    $member = portalMember();
    $schedule = ClassSchedule::factory()->create(['day_of_week' => now()->dayOfWeek]);
    $plan = app(WorkoutPlanAssignmentService::class)->assign($member, ['name' => 'Strength', 'start_date' => now()->toDateString()]);
    NutritionPlan::factory()->create(['member_id' => $member->id]);
    FoodItem::factory()->create();
    $product = Product::factory()->create();
    Invoice::factory()->create(['subscription_id' => $member->subscriptions()->first()->id]);
    $this->actingAs($member, 'member');

    foreach (['dashboard', 'plans', 'qr.show', 'qr.download', 'shop.index', 'shop.orders', 'classes.index', 'classes.my-bookings', 'fitness.workout-plan', 'fitness.nutrition-plan', 'fitness.food-log', 'password.edit'] as $name) {
        $this->get(route('member.'.$name))->assertOk();
    }

    $this->get(route('member.dashboard'))
        ->assertSee(route('member.classes.index'))
        ->assertSee(route('member.fitness.workout-plan'));
});

it('downloads the member invoice as pdf with translated labels', function (): void {
    $member = portalMember();
    $invoice = Invoice::factory()->create(['subscription_id' => $member->subscriptions()->first()->id]);

    $this->actingAs($member, 'member')
        ->get(route('member.invoices.pdf', $invoice))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $html = view('invoices.document', InvoiceDocument::viewData(InvoiceDocument::loadForRendering($invoice)))->render();

    expect($html)->not->toContain('app.invoices.');
});

it('shows each booked class as booked and allows rebooking after cancelling', function (): void {
    $this->travelTo(now()->startOfWeek(0)->addDays(2)->setTime(8, 0));
    $member = portalMember();
    $first = ClassSchedule::factory()->create(['day_of_week' => now()->dayOfWeek, 'start_time' => '17:00']);
    $second = ClassSchedule::factory()->create(['day_of_week' => now()->dayOfWeek, 'start_time' => '19:00']);
    $this->actingAs($member, 'member');
    $date = now()->toDateString();

    foreach ([$first, $second] as $schedule) {
        $this->post(route('member.classes.book'), ['schedule_id' => $schedule->id, 'date' => $date])
            ->assertSessionHasNoErrors();
    }

    $this->get(route('member.classes.index'))
        ->assertViewHas('memberBookings', fn (Collection $booked): bool => $booked->count() === 2)
        ->assertDontSee('name="schedule_id"', false);

    $booking = ClassBooking::query()->where('member_id', $member->id)->where('class_schedule_id', $first->id)->firstOrFail();
    $this->delete(route('member.classes.cancel', $booking))->assertSessionHasNoErrors();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);

    $this->get(route('member.classes.index'))->assertSee('name="schedule_id"', false);
    $this->post(route('member.classes.book'), ['schedule_id' => $first->id, 'date' => $date])
        ->assertSessionHasNoErrors();

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it('drops products that are no longer sold from the member cart', function (): void {
    $member = portalMember();
    $product = Product::factory()->create();
    StockLevel::query()->updateOrCreate(['product_id' => $product->id], ['quantity' => 5]);
    $this->actingAs($member, 'member');

    $this->post(route('member.shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
    $product->update(['is_active' => false]);

    $this->get(route('member.shop.index'))->assertOk()->assertSessionHas('member_shop_cart', []);
});

it('confirms a browser checkout without recording a new entry', function (): void {
    $member = portalMember();
    $member->ensureCheckinToken();
    $checkIn = CheckIn::factory()->create(['member_id' => $member->id, 'checked_in_at' => now()->subHour(), 'checked_out_at' => null]);
    $url = route('checkin.scan', $member->checkin_token);

    $this->from($url)
        ->post(route('checkin.checkout', $member->checkin_token))
        ->assertOk()
        ->assertSee(__('app.checkin.checkout_success', ['name' => $member->name]));

    expect($checkIn->fresh()->checked_out_at)->not->toBeNull()
        ->and(CheckIn::query()->count())->toBe(1);

    $this->from($url)
        ->post(route('checkin.checkout', $member->checkin_token))
        ->assertNotFound()
        ->assertSee(__('app.checkin.no_open_checkin'));
});

it('falls back to the current week when the week parameter is not a date', function (string $query): void {
    $this->actingAs(portalMember(), 'member')
        ->get(route('member.classes.index').'?'.$query)
        ->assertOk()
        ->assertViewHas('weekStart', fn ($weekStart): bool => $weekStart->isSameDay(now()->startOfWeek(0)));
})->with(['week=abc', 'week=2026-13-45', 'week[]=2026-01-01']);

it('rejects an invalid week on the class schedule api', function (string $query): void {
    $this->actingAs(adminPanelUser(), 'sanctum')
        ->getJson('/api/v1/classes/schedule?'.$query)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('week');
})->with(['week=abc', 'week[]=2026-01-01']);
