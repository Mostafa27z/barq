<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    /**
     * Generate and send a 6-digit OTP to the user's email for the given purpose.
     *
     * @return array{sent: bool, status: int, message: string, retry_after?: int, expires_in_minutes?: int}
     */
    public function issue(User $user, string $email, string $purpose): array
    {
        $normalizedEmail = $this->normalizeEmail($email);

        $existing = OtpCode::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($existing) {
            $cooldownEndsAt = $existing->created_at->copy()->addSeconds(OtpCode::RESEND_COOLDOWN_SECONDS);
            if ($cooldownEndsAt->isFuture()) {
                $retryAfter = max(1, (int) ceil(now()->diffInSeconds($cooldownEndsAt)));

                return [
                    'sent' => false,
                    'status' => 429,
                    'retry_after' => $retryAfter,
                    'message' => __('api.otp.cooldown', ['seconds' => $retryAfter]),
                ];
            }
        }

        $this->clear($normalizedEmail, $purpose);

        $plainOtp = str_pad(
            (string) random_int(0, (10 ** OtpCode::OTP_LENGTH) - 1),
            OtpCode::OTP_LENGTH,
            '0',
            STR_PAD_LEFT
        );

        OtpCode::create([
            'user_id' => $user->id,
            'email' => $normalizedEmail,
            'purpose' => $purpose,
            'code' => Hash::make($plainOtp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(OtpCode::EXPIRES_MINUTES),
        ]);

        $user->notify(
            (new SendOtpNotification($plainOtp, $purpose, OtpCode::EXPIRES_MINUTES, app()->getLocale()))
                ->locale(app()->getLocale())
        );

        return [
            'sent' => true,
            'status' => 200,
            'expires_in_minutes' => OtpCode::EXPIRES_MINUTES,
            'message' => __('api.otp.sent'),
        ];
    }

    /**
     * Verify a 6-digit OTP for the given email and purpose.
     *
     * @return array{valid: bool, status: int, message: string}
     */
    public function verify(string $email, string $purpose, string $plainOtp, bool $consume = true): array
    {
        $normalizedEmail = $this->normalizeEmail($email);

        $record = OtpCode::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if (! $record) {
            return [
                'valid' => false,
                'status' => 422,
                'message' => __('api.otp.invalid_or_expired'),
            ];
        }

        if ($record->expires_at->isPast()) {
            $record->delete();

            return [
                'valid' => false,
                'status' => 422,
                'message' => __('api.otp.expired'),
            ];
        }

        if ($record->attempts >= OtpCode::MAX_ATTEMPTS) {
            $record->delete();

            return [
                'valid' => false,
                'status' => 429,
                'message' => __('api.otp.too_many_attempts'),
            ];
        }

        if (! Hash::check($plainOtp, $record->code)) {
            $record->increment('attempts');

            if ($record->attempts >= OtpCode::MAX_ATTEMPTS) {
                $record->delete();

                return [
                    'valid' => false,
                    'status' => 429,
                    'message' => __('api.otp.too_many_attempts'),
                ];
            }

            return [
                'valid' => false,
                'status' => 422,
                'message' => __('api.otp.wrong_code'),
            ];
        }

        if ($consume) {
            $this->clear($normalizedEmail, $purpose);
        }

        return [
            'valid' => true,
            'status' => 200,
            'message' => __('api.otp.valid'),
        ];
    }

    /**
     * Remove any OTP records for an email and purpose.
     */
    public function clear(string $email, string $purpose): void
    {
        OtpCode::query()
            ->where('email', $this->normalizeEmail($email))
            ->where('purpose', $purpose)
            ->delete();
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
