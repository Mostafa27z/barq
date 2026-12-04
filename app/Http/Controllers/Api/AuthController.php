<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Http\Requests\Auth\VerifyResetOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * Register a new client account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $email = $request->filled('email')
            ? mb_strtolower(trim((string) $request->email))
            : null;

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $email,
            'national_id' => $request->national_id,
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'password' => Hash::make($request->password),
        ]);

        if ($user->email) {
            $this->otpService->issue($user, $user->email, OtpCode::PURPOSE_EMAIL_VERIFICATION);
        }

        $deviceName = $request->input('device_name', 'flutter_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], __('api.auth.registered'), 201);
    }

    /**
     * Authenticate user by phone or email and issue API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginValue = trim((string) $request->input('login'));
        $normalizedLogin = mb_strtolower($loginValue);

        $user = User::query()
            ->where('phone', $loginValue)
            ->orWhere(function ($q) use ($normalizedLogin) {
                $q->whereNotNull('email')->whereRaw('LOWER(email) = ?', [$normalizedLogin]);
            })
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse(__('api.auth.invalid_credentials'), 401);
        }

        if (! $user->is_active) {
            return $this->errorResponse(__('api.account_inactive'), 403);
        }

        $deviceName = $request->input('device_name', 'flutter_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], __('api.auth.logged_in'), 200);
    }

    /**
     * Get the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse([
            'user' => new UserResource($request->user()),
        ], __('api.auth.profile_fetched'));
    }

    /**
     * Update the authenticated user's profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $oldEmail = $user->email ? mb_strtolower(trim($user->email)) : null;
        $newEmail = $request->filled('email')
            ? mb_strtolower(trim((string) $request->email))
            : null;
        $emailChanged = $newEmail !== $oldEmail;

        if ($emailChanged && $oldEmail) {
            $this->otpService->clear($oldEmail, OtpCode::PURPOSE_EMAIL_VERIFICATION);
        }

        $user->forceFill([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $newEmail,
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        return $this->successResponse([
            'user' => new UserResource($user),
        ], __('api.auth.profile_updated'));
    }

    /**
     * Send email verification OTP to the authenticated user's email.
     */
    public function sendEmailVerificationOtp(Request $request): JsonResponse
    {
        $user = $request->user();

        if (empty($user->email)) {
            return $this->errorResponse(__('api.auth.no_email_for_verification'), 422);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->errorResponse(__('api.auth.email_already_verified'), 400);
        }

        $result = $this->otpService->issue($user, $user->email, OtpCode::PURPOSE_EMAIL_VERIFICATION);

        if (! $result['sent']) {
            return $this->errorResponse($result['message'], $result['status'], [
                'retry_after' => [$result['retry_after']],
            ]);
        }

        return $this->successResponse([
            'expires_in_minutes' => $result['expires_in_minutes'],
        ], __('api.auth.verification_otp_sent'));
    }

    /**
     * Verify the authenticated user's email using the 6-digit OTP.
     */
    public function verifyEmailOtp(VerifyEmailOtpRequest $request): JsonResponse
    {
        $user = $request->user();

        if (empty($user->email)) {
            return $this->errorResponse(__('api.auth.no_email_registered'), 422);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->errorResponse(__('api.auth.email_already_verified'), 400);
        }

        $result = $this->otpService->verify(
            $user->email,
            OtpCode::PURPOSE_EMAIL_VERIFICATION,
            $request->otp,
            consume: true,
        );

        if (! $result['valid']) {
            return $this->errorResponse($result['message'], $result['status']);
        }

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $this->successResponse([
            'user' => new UserResource($user->fresh()),
        ], __('api.auth.email_verified'));
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return $this->successResponse(null, __('api.auth.password_changed'));
    }

    /**
     * Revoke the current access token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, __('api.auth.logged_out'));
    }

    /**
     * Revoke all tokens for the authenticated user (logout from all devices).
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->successResponse(null, __('api.auth.logged_out_all'));
    }

    /**
     * Send password reset OTP to user email.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $user = $this->findUserByEmail($request->email);

        if (! $user) {
            return $this->errorResponse(__('api.auth.email_not_found'), 404);
        }

        if (! $user->is_active) {
            return $this->errorResponse(__('api.account_inactive'), 403);
        }

        $result = $this->otpService->issue($user, $user->email, OtpCode::PURPOSE_PASSWORD_RESET);

        if (! $result['sent']) {
            return $this->errorResponse($result['message'], $result['status'], [
                'retry_after' => [$result['retry_after']],
            ]);
        }

        return $this->successResponse([
            'expires_in_minutes' => $result['expires_in_minutes'],
        ], __('api.auth.reset_otp_sent'));
    }

    /**
     * Check whether the password reset OTP is valid before setting a new password.
     */
    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $user = $this->findUserByEmail($request->email);

        if (! $user) {
            return $this->errorResponse(__('api.otp.invalid_or_expired'), 422);
        }

        $result = $this->otpService->verify(
            $user->email,
            OtpCode::PURPOSE_PASSWORD_RESET,
            $request->otp,
            consume: false,
        );

        if (! $result['valid']) {
            return $this->errorResponse($result['message'], $result['status']);
        }

        return $this->successResponse(null, __('api.auth.reset_otp_valid'));
    }

    /**
     * Reset user password using the 6-digit OTP.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $user = $this->findUserByEmail($request->email);

        if (! $user) {
            return $this->errorResponse(__('api.otp.invalid_or_expired'), 422);
        }

        $result = $this->otpService->verify(
            $user->email,
            OtpCode::PURPOSE_PASSWORD_RESET,
            $request->otp,
            consume: true,
        );

        if (! $result['valid']) {
            return $this->errorResponse($result['message'], $result['status']);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        $user->tokens()->delete();

        return $this->successResponse(null, __('api.auth.password_reset_success'));
    }

    private function findUserByEmail(string $email): ?User
    {
        $normalizedEmail = mb_strtolower(trim($email));

        return User::query()
            ->whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();
    }
}
