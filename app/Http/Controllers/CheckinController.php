<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\CheckIns\CheckInResult;
use App\Services\CheckIns\CheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class CheckInController extends Controller
{
    public function __construct(
        private readonly CheckInService $checkIns,
    ) {}

    /**
     * Handle QR scan: validate token, decide outcome, record check-in.
     * Returns JSON for external scanners; HTML view for mobile browsers.
     */
    public function scan(Request $request, string $qrToken): JsonResponse|Response
    {
        return $this->respond($request, $this->checkIns->recordScan($qrToken));
    }

    /**
     * Record checkout for a member's latest open check-in.
     */
    public function checkout(Request $request, string $qrToken): JsonResponse|Response
    {
        $member = Member::where('checkin_token', $qrToken)->first();

        if (! $member) {
            return $this->respond($request, new CheckInResult('error', __('app.checkin.invalid_token'), 404));
        }

        $checkIn = $this->checkIns->openSessionQuery($member->id)
            ->latest('checked_in_at')
            ->first();

        if (! $checkIn) {
            return $this->respond($request, new CheckInResult('error', __('app.checkin.no_open_checkin'), 404, $member));
        }

        $checkIn->update(['checked_out_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('app.checkin.checkout_success', ['name' => $member->name]),
                'duration' => $checkIn->durationMinutes(),
            ]);
        }

        // Render the confirmation directly: redirecting back would reopen the
        // scan URL, which records a new entry for the member.
        return response()->view('checkin.scan', [
            'status' => 'checkout_success',
            'message' => __('app.checkin.checkout_success', ['name' => $member->name]),
            'member' => $member,
            'subscription' => null,
            'checkIn' => null,
            'qrToken' => $member->checkin_token,
            'canCheckout' => false,
        ]);
    }

    /**
     * Build a consistent response for both JSON (scanner) and HTML (mobile) clients.
     */
    private function respond(Request $request, CheckInResult $result): JsonResponse|Response
    {
        $member = $result->member;
        $checkIn = $result->entryRecorded() ? $result->checkIn : null;

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result->result,
                'message' => $result->message,
                'color' => $result->color(),
                'member' => $member ? ['id' => $member->id, 'name' => $member->name] : null,
                'subscription' => $result->subscription
                    ? ['id' => $result->subscription->id, 'plan' => $result->subscription->plan?->name]
                    : null,
                'checked_in_at' => $checkIn?->checked_in_at?->toIso8601String(),
            ], $result->httpStatus);
        }

        return response()->view('checkin.scan', [
            'status' => $result->result,
            'message' => $result->message,
            'member' => $member,
            'subscription' => $result->subscription,
            'checkIn' => $checkIn,
            'qrToken' => $member?->checkin_token,
            'canCheckout' => $member && $result->result === 'already_present',
        ], $result->httpStatus);
    }
}
