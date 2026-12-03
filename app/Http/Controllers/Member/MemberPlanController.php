<?php

namespace App\Http\Controllers\Member;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Plan;
use App\Services\Members\MemberPlanSelectionService;
use App\Support\AppConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MemberPlanController extends Controller
{
    public function __construct(private readonly MemberPlanSelectionService $planSelection) {}

    public function index(): View
    {
        $plans = Plan::query()
            ->where('status', Status::Active)
            ->orderBy('amount')
            ->get();

        /** @var Member $member */
        $member = auth('member')->user();
        $today = Carbon::today(AppConfig::timezone())->toDateString();

        $currentSubscription = $member->subscriptions()
            ->with('plan')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->whereNotIn('status', [
                Status::Cancelled->value,
                Status::Renewed->value,
                Status::Expired->value,
                Status::PendingPayment->value,
            ])
            ->latest('end_date')
            ->first();

        $pendingPlanIds = $member->subscriptions()
            ->where('status', Status::PendingPayment->value)
            ->pluck('plan_id');

        return view('member.plans.index', compact('plans', 'currentSubscription', 'pendingPlanIds'));
    }

    public function select(Plan $plan): RedirectResponse
    {
        /** @var Member $member */
        $member = auth('member')->user();

        $this->planSelection->select($member, $plan);

        return redirect()
            ->route('member.dashboard')
            ->with('success', __('app.member.plans.selected'));
    }
}
