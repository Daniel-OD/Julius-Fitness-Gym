<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Data fix that must run before the unique index on members.code: databases
 * holding duplicate codes (soft-deleted rows count too) would otherwise abort
 * the deploy half-way. Blank codes become NULL. For every duplicated code one
 * row keeps it (a live member before a deleted one, then the oldest) and the
 * others are renamed to "{code}-DUP{id}". Each change is logged.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('members')->where('code', '')->update(['code' => null]);

        $duplicatedCodes = DB::table('members')
            ->whereNotNull('code')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        foreach ($duplicatedCodes as $code) {
            $ids = DB::table('members')
                ->where('code', $code)
                ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->pluck('id');

            foreach ($ids->slice(1) as $id) {
                $newCode = "{$code}-DUP{$id}";

                DB::table('members')->where('id', $id)->update(['code' => $newCode]);

                Log::warning("Duplicate member code: member #{$id} renamed from {$code} to {$newCode}.");
            }
        }
    }

    /**
     * Irreversible: restoring the duplicates would violate the unique index.
     */
    public function down(): void {}
};
