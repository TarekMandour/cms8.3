<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\OtpSender;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\OtpRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\ResetPasswordRequest;
use App\Http\Requests\Api\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    /**
     * Create the account (or retry an unverified one) and send a verification code.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $phone = filled($data['phone'] ?? null) ? User::normalizeLogin($data['phone']) : null;
        $email = filled($data['email'] ?? null) ? User::normalizeLogin($data['email']) : null;

        $matches = User::query()
            ->when($phone, fn ($query) => $query->orWhere('phone', $phone))
            ->when($email, fn ($query) => $query->orWhere('email', $email))
            ->get();

        $user = $matches->shift() ?? new User;
        $matches->each->forceDelete();

        $user->fill(['name' => $data['name'], 'phone' => $phone, 'email' => $email, 'is_active' => 'active']);
        $user->password = $data['password'] ?? null;
        $user->save();

        $this->sendOtp($phone ?? $email, OtpCode::PURPOSE_LOGIN);

        return $this->success(['login' => $phone ?? $email], __('messages.registered'), 201);
    }

    /**
     * Sign in with phone/email and password.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::findByLogin($request->validated('login'));

        if (! $user || ! $user->password || ! Hash::check($request->validated('password'), $user->password)) {
            return $this->error(__('messages.invalid_credentials'), 401);
        }

        if (! $user->isVerified()) {
            return $this->error(__('messages.verify_first'), 403);
        }

        return $this->tokenResponse($user);
    }

    /**
     * Passwordless sign-in step 1: send a code. The answer never reveals whether the account exists.
     */
    public function requestOtp(OtpRequest $request): JsonResponse
    {
        $this->sendOtpToExistingUser($request->validated('login'), OtpCode::PURPOSE_LOGIN);

        return $this->success(null, __('messages.otp_sent'));
    }

    /**
     * Passwordless sign-in step 2 (also confirms a new registration).
     */
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $login = $request->validated('login');
        $user = User::findByLogin($login);

        if (! $user || ! OtpCode::check(User::normalizeLogin($login), $request->validated('code'), OtpCode::PURPOSE_LOGIN)) {
            return $this->error(__('messages.invalid_otp'), 422);
        }

        $user->markVerifiedFor($login);

        return $this->tokenResponse($user);
    }

    public function forgotPassword(OtpRequest $request): JsonResponse
    {
        $this->sendOtpToExistingUser($request->validated('login'), OtpCode::PURPOSE_RESET);

        return $this->success(null, __('messages.otp_sent'));
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $login = $request->validated('login');
        $user = User::findByLogin($login);

        if (! $user || ! OtpCode::check(User::normalizeLogin($login), $request->validated('code'), OtpCode::PURPOSE_RESET)) {
            return $this->error(__('messages.invalid_otp'), 422);
        }

        $user->password = $request->validated('password');
        $user->save();
        $user->markVerifiedFor($login);
        $user->tokens()->delete();

        return $this->success(null, __('messages.password_changed'));
    }

    /**
     * Revoke the current token and, when the app sends it, the device's push token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->filled('device_token')) {
            $user->devices()->where('token', $request->input('device_token'))->delete();
        }

        $user->currentAccessToken()->delete();

        return $this->success(null, __('messages.logged_out'));
    }

    private function tokenResponse(User $user): JsonResponse
    {
        if ($user->is_active !== 'active') {
            return $this->error(__('messages.account_inactive'), 403);
        }

        return $this->success([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    private function sendOtpToExistingUser(string $login, string $purpose): void
    {
        $user = User::findByLogin($login);

        if ($user && $user->is_active === 'active') {
            $this->sendOtp(User::normalizeLogin($login), $purpose);
        }
    }

    private function sendOtp(string $identifier, string $purpose): void
    {
        app(OtpSender::class)->send($identifier, OtpCode::issue($identifier, $purpose));
    }
}
