<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
            $table->boolean('two_step_exempt')->default(false);
            $table->timestamp('two_step_exempt_until')->nullable();
            $table->string('two_step_last_change')->nullable();
            $table->string('two_step_changed_by')->nullable();
            $table->timestamp('two_step_changed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'app_authentication_secret',
                'app_authentication_recovery_codes',
                'two_step_exempt',
                'two_step_exempt_until',
                'two_step_last_change',
                'two_step_changed_by',
                'two_step_changed_at',
            ]);
        });
    }
};
