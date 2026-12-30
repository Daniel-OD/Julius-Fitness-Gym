<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set only when a record becomes a real invoice: paid online, in full.
        Schema::table('invoices', function (Blueprint $table): void {
            $table->timestamp('issued_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('issued_at');
        });
    }
};
