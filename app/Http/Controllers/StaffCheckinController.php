<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Hr\AttendanceService;
use App\Services\Hr\StaffAttendanceResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Staff attendance by personal QR code. The URL alone grants nothing: the staff
 * member it belongs to must be signed in, and only a POST records anything.
 */
class StaffCheckinController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendance,
    ) {}

    public function show(Request $request, string $token): JsonResponse|Response
    {
        return $this->respond($request, $this->attendance->preview($token, $this->staffUser($request)));
    }

    public function store(Request $request, string $token): JsonResponse|Response
    {
        return $this->respond(
            $request,
            $this->attendance->refusalFor($token, $this->staffUser($request))
                ?? $this->attendance->recordScan($token),
        );
    }

    public function checkout(Request $request, string $token): JsonResponse|Response
    {
        return $this->respond(
            $request,
            $this->attendance->refusalFor($token, $this->staffUser($request))
                ?? $this->attendance->recordCheckout($token),
        );
    }

    private function staffUser(Request $request): User
    {
        $user = $request->user('web');
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function respond(Request $request, StaffAttendanceResult $result): JsonResponse|Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result->result,
                'message' => $result->message,
                'color' => $result->color(),
                'user' => $result->user ? ['id' => $result->user->id, 'name' => $result->user->name] : null,
            ], $result->httpStatus);
        }

        return response()->view('staff.checkin', [
            'status' => $result->result,
            'message' => $result->message,
            'user' => $result->user,
            'profile' => $result->profile,
            'token' => $result->profile?->attendance_token,
            'canCheckin' => $result->result === 'ready',
            'canCheckout' => $result->result === 'already_checked_in',
        ], $result->httpStatus);
    }
}
