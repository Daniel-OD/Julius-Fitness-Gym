<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * On PostgreSQL, turning the status enum into a string kept the old check
     * constraint, so "pending_payment" and "cancelled" were refused.
     * There is no down(): rows with the newer statuses would violate the old one.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS subscriptions_status_check');
        }
    }
};
