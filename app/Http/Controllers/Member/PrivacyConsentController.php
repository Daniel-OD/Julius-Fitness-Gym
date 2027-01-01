<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacyConsentController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $portal = $this->portal($request);

        if ($this->member($request)->privacy_accepted_at !== null) {
            return redirect()->route("{$portal}.dashboard");
        }

        return view('member.auth.privacy-consent', ['portal' => $portal]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['privacy' => ['accepted']],
            ['privacy.accepted' => __('app.member_data.consent_required')],
        );

        $member = $this->member($request);

        if ($member->privacy_accepted_at === null) {
            $member->forceFill(['privacy_accepted_at' => now()])->save();
        }

        return redirect()->intended(route($this->portal($request).'.dashboard'));
    }

    private function portal(Request $request): string
    {
        return $request->routeIs('client.*') ? 'client' : 'member';
    }

    private function member(Request $request): Member
    {
        $member = $this->portal($request) === 'client'
            ? $request->user()?->member
            : $request->user('member');

        abort_unless($member instanceof Member, 404);

        return $member;
    }
}
