<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL keeps the CHECK constraint of the original enum column when it is
 * changed to a string, so "pending_payment" and "cancelled" were rejected.
 * SQLite and MySQL drop the restriction together with the column change.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS subscriptions_status_check');
    }

    /**
     * Irreversible: existing rows may already hold statuses the old constraint rejects.
     */
    public function down(): void {}
};
