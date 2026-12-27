<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->boolean('is_free')->default(false)->index();
            $table->string('free_reason')->nullable();
            $table->decimal('free_value', 10, 2)->nullable();
            $table->foreignId('free_granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('free_granted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('free_granted_by');
            $table->dropIndex(['is_free']);
            $table->dropColumn(['is_free', 'free_reason', 'free_value', 'free_granted_at']);
        });
    }
};
