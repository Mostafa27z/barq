<?php

namespace App\Http\Requests\Auth;

class VerifyEmailOtpRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'otp' => ['required', 'string', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'otp.required' => __('api.validation.otp_required'),
            'otp.string' => __('api.validation.otp_string'),
            'otp.digits' => __('api.validation.otp_digits'),
        ];
    }
}
