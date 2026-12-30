<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The gym stopped collecting health data and asked for the old notes to be deleted for good.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('members')->whereNotNull('health_issue')->update(['health_issue' => null]);
    }
};
