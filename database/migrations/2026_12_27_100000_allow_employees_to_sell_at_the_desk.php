<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Sites installed before this have the employee role already, and deploys only run migrations.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::query()->where('name', 'employee')->where('guard_name', 'web')->first();

        $role?->givePermissionTo(Permission::findOrCreate('Use:DeskSales', 'web'));
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()->where('name', 'Use:DeskSales')->where('guard_name', 'web')->first()?->delete();
    }
};
