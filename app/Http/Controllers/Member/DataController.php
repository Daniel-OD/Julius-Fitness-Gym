<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Members\MemberDataExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The member's own GDPR requests: a copy of their data, and its erasure.
 */
class DataController extends Controller
{
    public function show(): View
    {
        return view('member.data.show', ['member' => $this->member()]);
    }

    public function download(MemberDataExport $export): StreamedResponse
    {
        $data = $export->build($this->member());

        return response()->streamDownload(
            function () use ($data): void {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            },
            'datele-mele.json',
            ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store, private'],
        );
    }

    /**
     * Only records the request: staff erase the data, because invoices must be kept.
     */
    public function requestDeletion(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'string', 'current_password:member']]);

        $member = $this->member();

        if ($member->deletion_requested_at === null) {
            $member->forceFill(['deletion_requested_at' => now()])->save();
        }

        return redirect()->route('member.data')->with('success', __('app.member_data.requested'));
    }

    public function cancelDeletion(): RedirectResponse
    {
        $this->member()->forceFill(['deletion_requested_at' => null])->save();

        return redirect()->route('member.data')->with('success', __('app.member_data.cancelled'));
    }

    private function member(): Member
    {
        /** @var Member $member */
        $member = Auth::guard('member')->user();

        return $member;
    }
}
