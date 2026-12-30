<?php

namespace App\Http\Controllers;

use App\Helpers\Helpers;
use App\Models\Member;
use App\Services\CheckIns\CheckInCodeService;
use App\Services\CheckIns\CheckInService;
use App\Services\CheckIns\KioskDevice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Self-service check-in and check-out. The screen is public-facing, so it is
 * told a first name and the outcome, never subscription or payment details.
 */
class KioskController extends Controller
{
    public function __construct(
        private readonly KioskDevice $device,
        private readonly CheckInService $checkIns,
        private readonly CheckInCodeService $codes,
    ) {}

    public function show(Request $request): View
    {
        return view('kiosk.show', [
            'isActivated' => $this->device->matches($request->cookie(KioskDevice::COOKIE)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($this->device->matches($request->cookie(KioskDevice::COOKIE)), 403);

        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:500']])['code']);

        if (! $this->checkIns->isEnabled()) {
            return $this->reply('red', __('app.checkin.disabled'));
        }

        if ($this->codes->isLiveCode($code)) {
            ['member' => $member, 'problem' => $problem] = $this->codes->redeem($code);

            if ($problem !== null || $member === null) {
                return $this->reply('red', __('app.checkin.code_'.($problem ?? 'invalid')));
            }
        } else {
            // Printed or downloaded codes: the check-in link or its bare token.
            $token = Str::of($code)->rtrim('/')->afterLast('/')->value();
            $member = $token === '' ? null : Member::where('checkin_token', $token)->first();

            if (! $member) {
                return $this->reply('red', __('app.checkin.code_invalid'));
            }

            if (! (bool) data_get(Helpers::getSettings(), 'checkin.kiosk_static_codes', false)) {
                return $this->reply('red', __('app.kiosk.fixed_code'));
            }
        }

        $result = $this->checkIns->recordKioskScan($member);

        $message = match ($result->result) {
            'success' => 'success',
            'grace_entry' => 'grace',
            'checkout' => 'checkout',
            'already_present' => 'already',
            'rate_limited' => 'recent',
            default => 'blocked',
        };

        return $this->reply(
            $result->color(),
            __("app.kiosk.{$message}", ['name' => Str::of($member->name)->trim()->before(' ')->value()]),
            $this->photoUrl($member),
        );
    }

    private function photoUrl(Member $member): ?string
    {
        if (blank($member->photo) || ! (bool) data_get(Helpers::getSettings(), 'checkin.kiosk_photo', false)) {
            return null;
        }

        return Storage::disk('member_photos')->temporaryUrl($member->photo, now()->addMinute());
    }

    private function reply(string $color, string $message, ?string $photo = null): JsonResponse
    {
        return response()->json(['color' => $color, 'message' => $message, 'photo' => $photo]);
    }
}
