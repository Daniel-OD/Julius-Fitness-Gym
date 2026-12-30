<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Members\MemberQrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrController extends Controller
{
    public function show(MemberQrCodeService $qrCodeService): View
    {
        /** @var Member $member */
        $member = auth('member')->user();
        $qrSvg = $qrCodeService->liveSvgForMember($member);

        return view('member.qr.show', compact('member', 'qrSvg'));
    }

    public function live(MemberQrCodeService $qrCodeService): JsonResponse
    {
        /** @var Member $member */
        $member = auth('member')->user();

        return response()->json($qrCodeService->livePayload($member))
            ->header('Cache-Control', 'no-store');
    }

    public function download(MemberQrCodeService $qrCodeService): Response
    {
        /** @var Member $member */
        $member = auth('member')->user();
        $member->ensureCheckinToken();

        $svg = $qrCodeService->svgForMember($member);
        $filename = 'member-'.$member->code.'-qr.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
