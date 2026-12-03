<?php

namespace App\Http\Controllers\Member;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Plan;
use App\Services\Members\MemberPlanSelectionService;
use App\Services\Subscriptions\SubscriptionStartDateResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemberPlanController extends Controller
{
    public function __construct(
        private readonly MemberPlanSelectionService $planSelection,
        private readonly SubscriptionStartDateResolver $startDates,
    ) {}

    public function index(): View
    {
        $plans = Plan::query()
            ->where('status', Status::Active)
            ->orderBy('amount')
            ->get();

        /** @var Member $member */
        $member = auth('member')->user();
        $coveredUntil = $this->startDates->coveredUntil($member->id);
        $nextStartDate = $coveredUntil?->addDay();

        $pendingPlanIds = $member->subscriptions()
            ->where('status', Status::PendingPayment->value)
            ->pluck('plan_id');

        return view('member.plans.index', compact('plans', 'pendingPlanIds', 'coveredUntil', 'nextStartDate'));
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
