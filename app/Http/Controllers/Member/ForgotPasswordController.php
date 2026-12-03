<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Email\MemberPortalEmailService;
use App\Services\Members\MemberPasswordResetLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Forgotten password: nothing changes until the member follows the link sent
 * to their address and chooses a new password.
 */
class ForgotPasswordController extends Controller
{
    public function __construct(
        private readonly MemberPasswordResetLink $resetLink,
        private readonly MemberPortalEmailService $portalEmail,
    ) {}

    public function create(): View
    {
        return view('member.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $member = Member::query()
            ->where('email', $validated['email'])
            ->first();

        if ($member instanceof Member) {
            RateLimiter::attempt(
                'member-password-reset:'.$member->id,
                3,
                fn () => $this->portalEmail->queuePasswordResetLink($member->id),
                3600,
            );
        }

        return back()->with('status', __('app.member_portal.password_reset_sent'));
    }

    public function edit(Request $request, Member $member): View
    {
        $this->ensureLinkIsUsable($request, $member);

        return view('member.auth.set-password', [
            'email' => $member->email,
            'formAction' => $request->getRequestUri(),
            'title' => __('app.member_portal.reset_password_title'),
            'intro' => __('app.member_portal.reset_password_intro'),
            'buttonLabel' => __('app.member_portal.reset_password_button'),
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $this->ensureLinkIsUsable($request, $member);

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $member->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
            'email_verified_at' => $member->email_verified_at ?? now(),
        ])->save();

        Auth::guard('member')->login($member);

        $request->session()->regenerate();

        return redirect()->route('member.dashboard');
    }

    private function ensureLinkIsUsable(Request $request, Member $member): void
    {
        abort_unless($this->resetLink->matches($member, $request->string('hash')->toString()), 403);
    }
}
