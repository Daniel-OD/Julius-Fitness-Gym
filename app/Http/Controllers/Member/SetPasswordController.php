<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Email\MemberPortalEmailService;
use App\Services\Members\MemberPasswordSetupLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * First-time password setup: the member proves ownership of the email address
 * by following a signed link sent to it.
 */
class SetPasswordController extends Controller
{
    public function __construct(
        private readonly MemberPasswordSetupLink $setupLink,
        private readonly MemberPortalEmailService $portalEmail,
    ) {}

    public function create(Request $request): View
    {
        return view('member.auth.set-password', [
            'email' => $request->string('email')->toString() ?: old('email'),
            'formAction' => null,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $member = Member::query()
            ->where('email', $validated['email'])
            ->whereNull('password')
            ->first();

        if ($member instanceof Member) {
            RateLimiter::attempt(
                'member-set-password:'.$member->id,
                3,
                fn () => $this->portalEmail->queuePortalInvitation($member->id),
                3600,
            );
        }

        return back()->with('status', __('app.member_portal.set_password_link_sent'));
    }

    public function edit(Request $request, Member $member): View
    {
        $this->ensureLinkIsUsable($request, $member);

        return view('member.auth.set-password', [
            'email' => $member->email,
            'formAction' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, Member $member): RedirectResponse
    {
        $this->ensureLinkIsUsable($request, $member);

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $member->forceFill([
            'password' => $validated['password'],
            'email_verified_at' => $member->email_verified_at ?? now(),
        ])->save();

        Auth::guard('member')->login($member);

        $request->session()->regenerate();

        return redirect()->intended('/member/dashboard');
    }

    private function ensureLinkIsUsable(Request $request, Member $member): void
    {
        abort_unless($this->setupLink->matches($member, $request->string('hash')->toString()), 403);
    }
}
