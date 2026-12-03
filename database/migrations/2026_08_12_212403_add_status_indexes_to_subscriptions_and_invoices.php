<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * subscriptions.{status,start_date,end_date} and invoices.{status,date} already have
     * single-column indexes from add_performance_indexes. What's still missing is a
     * composite covering the queries that filter on more than one of those columns
     * together (CheckInService, AnalyticsService, AtRiskMembersTableWidget) — a single-column
     * index can't serve a combined member_id+status+end_date or start_date+end_date predicate
     * as efficiently as one index built for that combination.
     */
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->index(['member_id', 'status', 'end_date']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['member_id', 'status', 'end_date']);
            $table->dropIndex(['start_date', 'end_date']);
        });
    }
};
