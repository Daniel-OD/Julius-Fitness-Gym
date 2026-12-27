<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('day_closings', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->index();
            // What the application had recorded when the day was closed.
            $table->decimal('expected_cash', 10, 2);
            $table->decimal('expected_card', 10, 2);
            $table->decimal('expected_other', 10, 2)->default(0);
            // What the person at the desk typed in.
            $table->decimal('opening_cash', 10, 2)->default(0);
            $table->decimal('counted_cash', 10, 2);
            $table->decimal('z_total', 10, 2);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_closings');
    }
};
