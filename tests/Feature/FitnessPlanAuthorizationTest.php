<?php

use App\Filament\Resources\NutritionPlans\Pages\EditNutritionPlan;
use App\Models\Member;
use App\Models\MemberInstructorAssignment;
use App\Models\MemberWorkoutPlan;
use App\Models\NutritionPlan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function fitnessInstructor(Member $assignedMember): User
{
    $role = Role::firstOrCreate(['name' => 'instructor', 'guard_name' => 'web']);

    foreach (['ViewAny', 'View', 'Update', 'Delete'] as $action) {
        foreach (['NutritionPlan', 'MemberWorkoutPlan'] as $model) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => "{$action}:{$model}", 'guard_name' => 'web']));
        }
    }

    $instructor = User::factory()->create(['must_change_password' => false]);
    $instructor->assignRole($role);

    MemberInstructorAssignment::query()->create([
        'member_id' => $assignedMember->id,
        'instructor_id' => $instructor->id,
    ]);

    return $instructor;
}

it('limits instructors to the fitness plans of their assigned members', function (string $planClass): void {
    $assigned = Member::factory()->create();
    $own = $planClass::factory()->for($assigned)->create();
    $foreign = $planClass::factory()->create();
    $instructor = fitnessInstructor($assigned);

    foreach (['view', 'update', 'delete'] as $ability) {
        expect($instructor->can($ability, $own))->toBeTrue()
            ->and($instructor->can($ability, $foreign))->toBeFalse();
    }
})->with([
    'nutrition plan' => [NutritionPlan::class],
    'workout plan' => [MemberWorkoutPlan::class],
]);

it('keeps administrators able to manage plans, including those of deleted members', function (): void {
    $plan = NutritionPlan::factory()->create();
    $plan->member->delete();
    $admin = adminPanelUser();

    expect($admin->can('update', $plan->fresh()))->toBeTrue()
        ->and(fitnessInstructor(Member::factory()->create())->can('update', $plan->fresh()))->toBeFalse();
});

it('blocks an instructor from opening the edit page of an unassigned member plan', function (): void {
    $assigned = Member::factory()->create();
    $own = NutritionPlan::factory()->for($assigned)->create();
    $foreign = NutritionPlan::factory()->create();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    actingAs(fitnessInstructor($assigned));

    Livewire::test(EditNutritionPlan::class, ['record' => $own->getRouteKey()])->assertSuccessful();
    // The resource query already hides the record, before the policy is asked.
    expect(fn () => Livewire::test(EditNutritionPlan::class, ['record' => $foreign->getRouteKey()]))
        ->toThrow(ModelNotFoundException::class);
});
