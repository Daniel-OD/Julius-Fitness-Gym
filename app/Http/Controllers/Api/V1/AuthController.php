<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Status;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Support\Data;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Authentication endpoints for API v1 (Sanctum bearer tokens).
 */
class AuthController extends ApiController
{
    /**
     * Create a Sanctum bearer token for a user.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->string('email')->toString())
            ->first();

        if (! $user || ! Hash::check(Data::string($request->input('password')), Data::string($user->password))) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->status === Status::Inactive) {
            throw ValidationException::withMessages([
                'email' => ['This account is deactivated.'],
            ]);
        }

        if ($user->hasTwoStepSignIn() && ! $this->passesTwoStep($user, Data::string($request->input('code')))) {
            throw ValidationException::withMessages([
                'code' => ['Enter the code from your authenticator app or a recovery code.'],
            ]);
        }

        $deviceName = Data::string($request->input('device_name')) ?: Data::string($request->userAgent(), 'api');
        $deviceName = mb_substr($deviceName, 0, 255);

        $token = $user->createToken($deviceName)->plainTextToken;

        $user->load('roles');

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    private function passesTwoStep(User $user, string $code): bool
    {
        if ($code === '') {
            return false;
        }

        $app = AppAuthentication::make();

        return $app->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true)
            || $app->verifyRecoveryCode($code, $user);
    }

    /**
     * Return the authenticated user (includes roles and permissions).
     */
    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        $user->load('roles');

        return new UserResource($user);
    }

    /**
     * Revoke the current token.
     */
    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->bearerToken() !== null) {
            $user->currentAccessToken()->delete();
        } else {
            $user->tokens()->delete();
        }

        return $this->noContent();
    }
}
