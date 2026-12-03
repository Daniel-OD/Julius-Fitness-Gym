<?php

use App\Contracts\SettingsRepository;
use App\Enums\SaleStatus;
use App\Filament\Resources\NutritionPlans\NutritionPlanResource;
use App\Filament\Resources\NutritionPlans\Pages\CreateNutritionPlan;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\MemberInstructorAssignment;
use App\Models\MemberWorkoutPlan;
use App\Models\NutritionPlan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\WorkoutLog;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * @param  list<string>  $permissions
 */
function permittedUser(string $roleName, array $permissions): User
{
    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return $user;
}

function exposureFitnessInstructor(): User
{
    return permittedUser('instructor', [
        'ViewAny:NutritionPlan', 'View:NutritionPlan', 'Create:NutritionPlan', 'Update:NutritionPlan',
    ]);
}

it('does not let an instructor open the nutrition plan of an unassigned member', function (): void {
    $instructor = exposureFitnessInstructor();
    $foreign = NutritionPlan::factory()->create();
    $own = NutritionPlan::factory()->create();
    MemberInstructorAssignment::query()->create(['member_id' => $own->member_id, 'instructor_id' => $instructor->id]);

    actingAs($instructor);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    get(NutritionPlanResource::getUrl('edit', ['record' => $foreign]))->assertNotFound();
    expect(NutritionPlanResource::getEloquentQuery()->pluck('id')->all())->toBe([$own->id]);
});

it('does not let an instructor create a plan for an unassigned member', function (): void {
    $member = Member::factory()->create();
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs(exposureFitnessInstructor())
        ->test(CreateNutritionPlan::class)
        ->fillForm(['member_id' => $member->id, 'name' => 'Plan', 'start_date' => now()->toDateString()])
        ->call('create')
        ->assertHasFormErrors(['member_id']);

    expect(NutritionPlan::query()->count())->toBe(0);
});

it('never returns whatsapp credentials from the settings api', function (): void {
    $repository = app(SettingsRepository::class);
    $original = $repository->get();

    try {
        $repository->put(['notifications' => ['whatsapp' => ['api_key' => 'wa-key', 'api_secret' => 'wa-secret']]]);
        Sanctum::actingAs(permittedUser('settings_reader', ['View:Settings']));

        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.notifications.whatsapp.api_key', '')
            ->assertJsonPath('data.notifications.whatsapp.api_secret', '');
    } finally {
        $repository->put($original);
    }
});

it('exposes only the instructor name with a client booking', function (): void {
    $instructor = User::factory()->create(['contact' => '0700000000']);
    $user = User::factory()->create();
    $member = Member::factory()->create();
    $member->user()->associate($user)->save();
    $schedule = ClassSchedule::factory()->create([
        'gym_class_id' => GymClass::factory()->create(['instructor_id' => $instructor->id])->id,
    ]);
    ClassBooking::factory()->create([
        'member_id' => $member->id,
        'class_schedule_id' => $schedule->id,
        'booked_date' => now()->addDay()->toDateString(),
    ]);
    Sanctum::actingAs($user);

    $payload = $this->getJson('/api/v1/bookings')->assertOk()->json('data.0.schedule.gym_class.instructor');

    expect(array_keys($payload))->toBe(['id', 'name']);
});

it('ignores an invented payment method at member checkout', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);
    $product = Product::factory()->create(['is_active' => true, 'track_stock' => false]);

    actingAs($member, 'member')
        ->withSession(['member_shop_cart' => [$product->id => 1]])
        ->post(route('member.shop.checkout'), ['payment_method' => 'free'])
        ->assertSessionHasNoErrors();

    // The member does not choose how an order is paid; staff record it at reception.
    expect(Sale::query()->sole()->payment_method)->toBe('cash')
        ->and(Sale::query()->sole()->status)->toBe(SaleStatus::Pending);
});

it('does not attach a workout log to another member plan day', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);
    $day = MemberWorkoutPlan::factory()->create()->days()->create(['day_number' => 1, 'name' => 'Day 1']);

    actingAs($member, 'member')
        ->post(route('member.fitness.workout.log'), ['plan_day_id' => $day->id])
        ->assertSessionHasErrors('plan_day_id');

    expect(WorkoutLog::query()->count())->toBe(0);
});

it('answers the staff forgot password form the same way for unknown addresses', function (): void {
    Notification::fake();

    from('/forgot-password')
        ->post('/forgot-password', ['email' => 'nobody@example.com'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');
});

it('rate limits public account forms', function (string $uri): void {
    foreach (range(1, 6) as $attempt) {
        post($uri, []);
    }

    post($uri, [])->assertTooManyRequests();
})->with(['/member/register', '/forgot-password']);

it('rate limits probing for accounts without a password', function (): void {
    $member = Member::factory()->create(['password' => null]);

    foreach (range(1, 5) as $attempt) {
        post('/member/login', ['email' => $member->email, 'password' => 'x']);
    }

    post('/member/login', ['email' => $member->email, 'password' => 'x'])
        ->assertSessionHasErrors('email');
});
