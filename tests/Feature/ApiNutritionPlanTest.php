<?php

use App\Enums\MealType;
use App\Models\FoodItem;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanMealItem;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

it('returns a member nutrition plan with item and meal macros', function (): void {
    $admin = adminPanelUser();
    $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'View:NutritionPlan', 'guard_name' => 'web']));

    $food = FoodItem::factory()->create([
        'calories_per_100g' => 200,
        'protein' => 20,
        'carbs' => 10,
        'fat' => 8,
        'fiber' => 4,
    ]);
    $plan = NutritionPlan::factory()->create();
    $meal = $plan->meals()->create(['meal_type' => MealType::cases()[0], 'name' => 'First meal', 'order' => 1]);
    NutritionPlanMealItem::query()->create(['meal_id' => $meal->id, 'food_item_id' => $food->id, 'quantity' => 150, 'unit' => 'g']);

    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/members/{$plan->member_id}/nutrition-plan")
        ->assertOk()
        ->assertJsonPath('data.meals.0.items.0.food_item_id', $food->id)
        ->assertJsonPath('data.meals.0.items.0.macros.calories', 300)
        ->assertJsonPath('data.meals.0.macros.protein', 30);
});
