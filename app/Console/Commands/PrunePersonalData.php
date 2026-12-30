<?php

namespace App\Console\Commands;

use App\Models\CheckIn;
use App\Models\Enquiry;
use App\Models\Member;
use App\Services\Members\MemberPersonalData;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the retention periods promised in the privacy policy. What it removes cannot be restored.
 */
class PrunePersonalData extends Command
{
    private const int CHECK_IN_YEARS = 1;

    private const int RECORD_YEARS = 5;

    protected $signature = 'gym:prune-personal-data';

    protected $description = 'Delete gym visits, enquiries and former members whose retention period has passed';

    public function handle(MemberPersonalData $personalData): int
    {
        $now = CarbonImmutable::now(AppConfig::timezone());
        $cutoff = $now->subYears(self::RECORD_YEARS);

        $checkIns = CheckIn::withTrashed()
            ->where('checked_in_at', '<', $now->subYears(self::CHECK_IN_YEARS))
            ->forceDelete();

        $enquiries = 0;
        Enquiry::withTrashed()->where('created_at', '<', $cutoff)->eachById(function (Enquiry $enquiry) use (&$enquiries): void {
            $enquiry->followUps()->withTrashed()->forceDelete();
            $enquiry->forceDelete();
            $enquiries++;
        });

        $members = 0;
        $this->formerMembers($cutoff)->eachById(function (Member $member) use ($personalData, &$members): void {
            $personalData->erase($member);
            $members++;
        });

        $this->info("Removed {$checkIns} gym visits, {$enquiries} enquiries and the data of {$members} former members.");

        return self::SUCCESS;
    }

    /**
     * Members whose last subscription ended before the cutoff and who still have personal data.
     *
     * @return Builder<Member>
     */
    private function formerMembers(CarbonImmutable $cutoff): Builder
    {
        return Member::withTrashed()
            ->where('created_at', '<', $cutoff)
            ->whereDoesntHave('subscriptions', fn (Builder $query) => $query
                ->withTrashed()
                ->whereDate('end_date', '>=', $cutoff->toDateString()))
            ->where(fn (Builder $query) => $query
                ->whereNotNull('email')
                ->orWhereNotNull('contact')
                ->orWhereNotNull('address')
                ->orWhereNotNull('dob')
                ->orWhereNotNull('photo'));
    }
}
