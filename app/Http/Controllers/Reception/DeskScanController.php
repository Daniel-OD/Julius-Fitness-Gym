<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reception\ScanRequest;
use App\Services\CheckIns\CheckInService;
use Illuminate\Http\JsonResponse;

/**
 * A member scans while reception is working on something else: same entry and
 * exit rules as the self-service screen, with the answer staff need to see.
 */
class DeskScanController extends Controller
{
    public function __invoke(ScanRequest $request, CheckInService $checkIns): JsonResponse
    {
        $result = $checkIns->recordStationScan(
            $request->string('code')->trim()->value(),
            allowFixedCodes: true,
        );

        return response()->json([
            'color' => $result->color(),
            'accepted' => $result->entryRecorded() || $result->result === 'checkout',
            'name' => $result->member?->name,
            'message' => $result->result === 'already_present' && $result->member
                ? __('app.kiosk.already', ['name' => $result->member->name])
                : $result->message,
        ]);
    }
}
