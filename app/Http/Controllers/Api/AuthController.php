<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    use ApiResponseTrait;

    /**
     * Register a new client account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email ?: null,
            'national_id' => $request->national_id,
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'password' => Hash::make($request->password),
        ]);

        $deviceName = $request->input('device_name', 'flutter_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'تم إنشاء حسابك بنجاح، أهلاً بيك في برق.', 201);
    }

    /**
     * Authenticate user by phone or email and issue API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginValue = trim((string) $request->input('login'));

        $user = User::query()
            ->where('phone', $loginValue)
            ->orWhere(function ($q) use ($loginValue) {
                $q->whereNotNull('email')->where('email', $loginValue);
            })
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('رقم الموبايل أو الإيميل أو كلمة السر غلط.', 401);
        }

        if (! $user->is_active) {
            return $this->errorResponse('الحساب ده موقوف حالياً، تواصل مع خدمة العملاء.', 403);
        }

        $deviceName = $request->input('device_name', 'flutter_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'تم تسجيل الدخول بنجاح.', 200);
    }

    /**
     * Get the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse([
            'user' => new UserResource($request->user()),
        ], 'تم جلب بيانات الحساب بنجاح.');
    }

    /**
     * Update the authenticated user's profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->filled('email') ? $request->email : null,
        ]);

        return $this->successResponse([
            'user' => new UserResource($user),
        ], 'تم تحديث بيانات حسابك بنجاح.');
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

        return $this->successResponse(null, 'تم تغيير كلمة السر بنجاح.');
    }

    /**
     * Revoke the current access token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, 'تم تسجيل الخروج بنجاح.');
    }

    /**
     * Revoke all tokens for the authenticated user (logout from all devices).
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->successResponse(null, 'تم تسجيل الخروج من كل الأجهزة بنجاح.');
    }

    /**
     * Send password reset link to user email.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return $this->successResponse(null, 'بعتنالك رابط إعادة تعيين كلمة السر على إيميلك.');
        }

        return $this->errorResponse('مقدرناش نبعت رابط استرجاع كلمة السر للإيميل ده.', 400);
    }

    /**
     * Reset user password using token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->successResponse(null, 'تم تغيير كلمة السر بنجاح، تقدر تسجل دخول دلوقتي.');
        }

        return $this->errorResponse('رابط استرجاع كلمة السر غير صالح أو انتهت صلاحيته.', 400);
    }
}
