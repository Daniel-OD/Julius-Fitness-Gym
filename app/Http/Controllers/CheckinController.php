<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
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
     * A member's QR link, opened by a signed-in staff phone camera. Anyone else
     * records nothing: members could otherwise check in from home.
     */
    public function scan(Request $request, string $qrToken): JsonResponse|Response
    {
        if (! $this->isStaff($request)) {
            return $this->staffOnly($request);
        }

        return $this->respond($request, $this->checkIns->recordScan($qrToken));
    }

    /**
     * Record checkout for a member's latest open check-in.
     *
     * Browsers get the result page directly: redirecting back would reopen the
     * scan link and check the member in again.
     */
    public function checkout(Request $request, string $qrToken): JsonResponse|Response
    {
        if (! $this->isStaff($request)) {
            return $this->staffOnly($request);
        }

        $member = Member::where('checkin_token', $qrToken)->first();

        if (! $member) {
            return $this->checkoutResponse($request, 'error', __('app.checkin.invalid_token'), 404);
        }

        $checkIn = $this->checkIns->openSessionQuery($member->id)
            ->latest('checked_in_at')
            ->first();

        if (! $checkIn) {
            return $this->checkoutResponse($request, 'error', __('app.checkin.no_open_checkin'), 404, $member);
        }

        $checkIn->update(['checked_out_at' => now()]);

        return $this->checkoutResponse(
            $request,
            'success',
            __('app.checkin.checkout_success', ['name' => $member->name]),
            200,
            $member,
            $checkIn->durationMinutes(),
        );
    }

    private function isStaff(Request $request): bool
    {
        return $request->user('web')?->can('viewAny', CheckIn::class) ?? false;
    }

    private function staffOnly(Request $request): JsonResponse|Response
    {
        return $this->checkoutResponse($request, 'staff_only', __('app.checkin.show_at_gym'), 403);
    }

    private function checkoutResponse(
        Request $request,
        string $status,
        string $message,
        int $httpStatus,
        ?Member $member = null,
        ?int $duration = null,
    ): JsonResponse|Response {
        if ($request->expectsJson()) {
            return response()->json(
                ['status' => $status, 'message' => $message] + ($status === 'success' ? ['duration' => $duration] : []),
                $httpStatus,
            );
        }

        return response()->view('checkin.scan', [
            'status' => $status,
            'message' => $message,
            'member' => $member,
            'subscription' => null,
            'checkIn' => null,
        ], $httpStatus);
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
